<?php

declare(strict_types=1);

/**
 * El revisor automático: mira las citas verificadas y deja en revisiones.csv lo que una máquina puede comprobar, con
 * su revisor («auto:revisar-auto»), la herramienta y la fecha. Ver «Revisor automático» en REVISIONES.md.
 *
 *   php citas-pos/bin/revisar-auto.php                    # muestra qué filas pondría o cambiaría (no escribe)
 *   php citas-pos/bin/revisar-auto.php --escribir         # las escribe en revisiones.csv
 *   php citas-pos/bin/revisar-auto.php --comprobar        # sale con 1 si hay filas por poner o cambiar
 *   … --segundo=<json> --min-acuerdo=90                   # el segundo etiquetador y el acuerdo mínimo (por ciento)
 *
 * Alcance «cita»: «correcto» si al menos dos fuentes de dominios distintos traen un extracto guardado (el campo
 * «extracto» de la fuente, una ruta bajo datos/) que contiene el texto exacto; si no, «dudoso» con lo que falló.
 * Alcance «etiquetas»: las etiquetas deben reconstruir el texto y coincidir, palabra por palabra y en su lugar, con las
 * de un segundo etiquetador independiente (datos/segundo-etiquetador.json: {"herramienta": …, "etiquetas": {id: […]}});
 * con el acuerdo mínimo es «correcto», con menos «dudoso». Sin segundo etiquetador no se pone fila de etiquetas.
 * Nunca toca la fila de otro revisor, y no escribe nada sobre un elemento que una persona dejó en «corregir» o
 * «dudoso»: ese bloqueo solo lo resuelve ella.
 */

require_once __DIR__ . '/lib/paleta.php';
require_once __DIR__ . '/lib/fuentes.php';

const REVISOR_AUTO = 'auto:revisar-auto';
const MIN_ACUERDO_POR_DEFECTO = 90.0;

/**
 * El texto de un extracto guardado, o null si la ruta no existe o se sale de datos/.
 */
function leerExtracto(string $ruta): ?string
{
    $base = realpath(DATOS_DINAMICOS);
    $real = realpath(DATOS_DINAMICOS . '/' . $ruta);
    if ($base === false || $real === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) {
        return null;
    }
    return (string) file_get_contents($real);
}

/**
 * @param array<string, mixed> $c una cita verificada con texto
 * @return array{string, string} veredicto y nota
 */
function revisarCita(array $c): array
{
    $dominios = [];
    $fallos = [];
    foreach (is_array($c['fuentes'] ?? null) ? $c['fuentes'] : [] as $i => $f) {
        $k = $i + 1;
        if (!is_array($f) || !is_string($f['url'] ?? null)) {
            $fallos[] = "la fuente $k no tiene el formato de una fuente";
            continue;
        }
        $extracto = is_string($f['extracto'] ?? null) ? leerExtracto($f['extracto']) : null;
        if ($extracto === null) {
            $fallos[] = "la fuente $k no tiene un extracto guardado que se pueda leer";
        } elseif (!contieneTexto($extracto, (string) $c['texto'])) {
            $fallos[] = "el extracto de la fuente $k no contiene el texto exacto";
        } else {
            $dominios[dominioPrincipal($f['url'])] = true;
        }
    }
    if (count($dominios) >= 2) {
        return ['correcto', 'El texto exacto está en los extractos de ' . count($dominios) . ' sitios distintos (' . implode(', ', array_keys($dominios)) . ').'];
    }
    return ['dudoso', 'Hacen falta extractos de dos sitios distintos con el texto exacto y hay ' . count($dominios) . ': ' . ($fallos === [] ? 'ninguna fuente' : implode('; ', $fallos)) . '.'];
}

/**
 * Cada palabra con su categoría y el lugar donde empieza, contando solo los caracteres que no son espacio: dos
 * etiquetadores que parten distinto el texto no coinciden en una palabra que no parten igual, pero sí en el resto.
 *
 * @param list<array{string, string}> $palabras
 * @return array<string, string> "lugar|forma" => categoría
 */
function posiciones(array $palabras): array
{
    $mapa = [];
    $lugar = 0;
    foreach ($palabras as [$forma, $cat]) {
        $mapa[$lugar . '|' . $forma] = $cat;
        $lugar += mb_strlen(preg_replace('/\s+/u', '', $forma) ?? $forma);
    }
    return $mapa;
}

/**
 * @param array<string, mixed> $c
 * @param array{herramienta: string, etiquetas: array<string, list<array{string, string}>>}|null $segundo
 * @return array{string, string}|null veredicto y nota, o null si no hay con qué comparar
 */
function revisarEtiquetas(array $c, ?array $segundo, float $minimo): ?array
{
    try {
        trozos((string) $c['id'], (string) $c['texto'], $c['etiquetas']);
    } catch (RuntimeException $e) {
        return ['dudoso', 'Las etiquetas no reconstruyen el texto: ' . $e->getMessage()];
    }
    $otro = $segundo['etiquetas'][$c['id']] ?? null;
    if ($segundo === null || $otro === null) {
        return null;
    }
    $mias = posiciones($c['etiquetas']);
    $suyas = posiciones($otro);
    $total = max(count($mias), count($suyas));
    $iguales = count(array_filter($mias, static fn (string $cat, string $k): bool => ($suyas[$k] ?? null) === $cat, ARRAY_FILTER_USE_BOTH));
    $acuerdo = $total === 0 ? 0.0 : 100 * $iguales / $total;
    $resumen = sprintf('%.1f %% de acuerdo con %s (%d de %d palabras)', $acuerdo, $segundo['herramienta'], $iguales, $total);
    if ($acuerdo >= $minimo) {
        return ['correcto', "$resumen; el mínimo es " . rtrim(rtrim(sprintf('%.1f', $minimo), '0'), '.') . ' %.'];
    }
    $distintas = [];
    foreach ($mias as $k => $cat) {
        if (($suyas[$k] ?? null) !== $cat) {
            $distintas[] = explode('|', $k, 2)[1] . ' (' . $cat . ' / ' . ($suyas[$k] ?? 'otra segmentación') . ')';
        }
    }
    return ['dudoso', "$resumen, por debajo del mínimo de " . rtrim(rtrim(sprintf('%.1f', $minimo), '0'), '.') . ' %. Difieren: ' . implode(', ', array_slice($distintas, 0, 5)) . (count($distintas) > 5 ? '…' : '') . '.'];
}

/** @param list<string> $argv */
function main(array $argv): int
{
    $modo = 'ver';
    $ruta2 = DATOS_DINAMICOS . '/segundo-etiquetador.json';
    $minimo = MIN_ACUERDO_POR_DEFECTO;
    foreach (array_slice($argv, 1) as $a) {
        if ($a === '--escribir' || $a === '--comprobar') {
            $modo = substr($a, 2);
        } elseif (str_starts_with($a, '--segundo=')) {
            $ruta2 = substr($a, 10);
        } elseif (preg_match('/^--min-acuerdo=(\d+(?:\.\d+)?)\z/', $a, $m) === 1 && (float) $m[1] <= 100) {
            $minimo = (float) $m[1];
        } else {
            fwrite(STDERR, "Argumento desconocido o inválido: $a\n");
            return 1;
        }
    }

    try {
        $hoy = hoy()->format('Y-m-d');
        $citas = leerJson(DATOS_DINAMICOS . '/citas.json')['citas'] ?? [];
        $segundo = is_file($ruta2) ? leerJson($ruta2) : null;
        if ($segundo !== null && (!textoNoVacio($segundo['herramienta'] ?? null) || !is_array($segundo['etiquetas'] ?? null))) {
            throw new RuntimeException("$ruta2 debe tener «herramienta» y «etiquetas».");
        }
        $archivo = DATOS_DINAMICOS . '/revisiones.csv';
        $registro = leerRevisiones($archivo);
    } catch (RuntimeException | JsonException $e) {
        fwrite(STDERR, 'ERROR ' . $e->getMessage() . "\n");
        return 1;
    }

    $filas = array_map(static fn (array $par): array => $par[1], $registro['filas']);
    $bloqueadasPorPersona = [];
    foreach ($filas as $f) {
        if (count($f) === 7 && $f[4] !== REVISOR_AUTO && in_array($f[3], VEREDICTOS_QUE_BLOQUEAN, true)) {
            $bloqueadasPorPersona["{$f[0]}|{$f[1]}|{$f[2]}"] = $f[4];
        }
    }

    $pendientes = 0;
    $vigentes = []; // los elementos que el revisor automático sabe comprobar hoy (o que una persona dejó abiertos)
    foreach ($citas as $c) {
        if (($c['estado'] ?? null) !== 'verificada' || !textoNoVacio($c['texto'] ?? null)) {
            continue;
        }
        $decisiones = ['cita' => revisarCita($c)];
        if (is_array($c['etiquetas'] ?? null)) {
            $decisiones['etiquetas'] = revisarEtiquetas($c, $segundo, $minimo);
        }
        foreach ($decisiones as $alcance => $d) {
            $clave = "{$c['idioma']}|$alcance|{$c['id']}";
            if ($d === null) {
                echo "SIN COMPARAR  {$c['id']} ($alcance): falta el segundo etiquetador.\n";
                continue;
            }
            $vigentes[$clave] = true;
            if (isset($bloqueadasPorPersona[$clave])) {
                echo "BLOQUEADA     {$c['id']} ($alcance): {$bloqueadasPorPersona[$clave]} la dejó abierta; el revisor automático no la toca.\n";
                continue;
            }
            [$veredicto, $nota] = $d;
            $nueva = [$c['idioma'], $alcance, $c['id'], $veredicto, REVISOR_AUTO, $hoy, $nota];
            $donde = null;
            foreach ($filas as $i => $f) {
                if (count($f) === 7 && "{$f[0]}|{$f[1]}|{$f[2]}" === $clave && $f[4] === REVISOR_AUTO) {
                    $donde = $i;
                }
            }
            if ($donde !== null && $filas[$donde][3] === $veredicto && $filas[$donde][6] === $nota) {
                continue; // ya está al día; la fecha no cuenta
            }
            $pendientes++;
            echo ($donde === null ? 'PONER         ' : 'CAMBIAR       ') . "{$c['id']} ($alcance): $veredicto. $nota\n";
            if ($donde === null) {
                $filas[] = $nueva;
            } else {
                $filas[$donde] = $nueva;
            }
        }
    }

    // Un «correcto» suyo que ya no se puede volver a comprobar (la cita dejó de estar verificada, perdió el texto o las
    // etiquetas, o falta el segundo etiquetador) no se queda aprobando: pasa a «dudoso» hasta que se vuelva a revisar.
    foreach ($filas as $i => $f) {
        if (count($f) === 7 && $f[4] === REVISOR_AUTO && in_array($f[3], VEREDICTOS_QUE_APRUEBAN, true) && !isset($vigentes["{$f[0]}|{$f[1]}|{$f[2]}"])) {
            $pendientes++;
            echo "OBSOLETA      {$f[2]} ({$f[1]}): el «correcto» automático ya no se puede comprobar; pasa a dudoso.\n";
            $filas[$i] = [$f[0], $f[1], $f[2], 'dudoso', REVISOR_AUTO, $hoy, 'El revisor automático ya no puede comprobarlo: la cita ya no está verificada, no tiene texto o etiquetas, o falta el segundo etiquetador. Hay que volver a revisarla.'];
        }
    }

    if ($pendientes === 0) {
        echo "El revisor automático no tiene nada que poner ni cambiar.\n";
        return 0;
    }
    if ($modo === 'escribir') {
        $fh = fopen($archivo, 'wb');
        if ($fh === false) {
            fwrite(STDERR, "ERROR no se pudo escribir $archivo\n");
            return 1;
        }
        fputcsv($fh, $registro['cabecera'], ',', '"', '');
        foreach ($filas as $f) {
            fputcsv($fh, $f, ',', '"', '');
        }
        fclose($fh);
        echo "$pendientes fila(s) escrita(s) en revisiones.csv.\n";
        return 0;
    }
    echo "$pendientes fila(s) por poner o cambiar" . ($modo === 'comprobar' ? ".\n" : " (con --escribir se escriben).\n");
    return $modo === 'comprobar' ? 1 : 0;
}

exit(main($argv));
