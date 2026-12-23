<?php

declare(strict_types=1);

/**
 * El revisor automático: mira las citas verificadas y deja en revisiones.csv lo que una máquina puede comprobar, con
 * su revisor («auto:revisar-auto»), la herramienta y la fecha. Ver «Revisor automático» en docs/REVISIONES.md.
 *
 *   php citas-pos/bin/revisar-auto.php                    # muestra qué filas pondría o cambiaría (no escribe)
 *   php citas-pos/bin/revisar-auto.php --escribir         # las escribe en revisiones.csv
 *   php citas-pos/bin/revisar-auto.php --comprobar        # sale con 1 si hay filas por poner o cambiar
 *   … --segundo=<json> --min-acuerdo=90                   # el segundo etiquetador y el acuerdo mínimo (por ciento)
 *
 * Alcance «cita»: «correcto» si al menos dos fuentes de dominios distintos traen un extracto guardado (el campo
 * «extracto» de la fuente, una ruta bajo datos/dinamicos/) que contiene el texto exacto; si no, «dudoso» con lo que falló.
 * Alcance «etiquetas»: las etiquetas deben reconstruir el texto y coincidir, palabra por palabra y en su lugar, con las
 * de un segundo etiquetador independiente (datos/dinamicos/segundo-etiquetador.json: {"herramienta": …, "etiquetas": {id: […]}});
 * con el acuerdo mínimo es «correcto», con menos «dudoso». Sin segundo etiquetador no se pone fila de etiquetas.
 * Nunca toca la fila de otro revisor, y no escribe nada sobre un elemento que una persona dejó en «corregir» o
 * «dudoso»: ese bloqueo solo lo resuelve ella.
 */

require_once __DIR__ . '/../src/cargar.php';

/**
 * @param list<string> $argv
 * @return array{modo: string, segundo: string, minimo: float} modo: «ver», «escribir» o «comprobar»
 * @throws InvalidArgumentException con el mensaje para mostrar si un argumento no se conoce o no vale
 */
function leerArgumentos(array $argv): array
{
    $opciones = ['modo' => 'ver', 'segundo' => DATOS_DINAMICOS . '/segundo-etiquetador.json', 'minimo' => MIN_ACUERDO_POR_DEFECTO];
    foreach (array_slice($argv, 1) as $argumento) {
        if ($argumento === '--escribir' || $argumento === '--comprobar') {
            $opciones['modo'] = substr($argumento, 2);
        } elseif (($valor = valorDeOpcion($argumento, 'segundo')) !== null) {
            $opciones['segundo'] = $valor;
        } elseif (($valor = valorDeOpcion($argumento, 'min-acuerdo')) !== null && preg_match('/^\d+(?:\.\d+)?\z/', $valor) === 1 && (float) $valor <= 100) {
            $opciones['minimo'] = (float) $valor;
        } else {
            throw new InvalidArgumentException("Argumento desconocido o inválido: $argumento");
        }
    }
    return $opciones;
}

/**
 * Lo que lee el revisor: las citas, el segundo etiquetador (o null si no hay archivo) y el registro de revisiones.
 *
 * @return array{array<int, mixed>, array<string, mixed>|null, array{cabecera: list<string|null>, filas: list<array{int, list<string|null>}>}}
 * @throws RuntimeException|JsonException si un archivo no se puede leer o no tiene la forma esperada
 */
function leerEntradas(string $rutaSegundo): array
{
    $citas = leerJson(DATOS_DINAMICOS . '/citas.json')['citas'] ?? [];
    $segundo = is_file($rutaSegundo) ? leerJson($rutaSegundo) : null;
    if ($segundo !== null && (!esTextoNoVacio($segundo['herramienta'] ?? null) || !is_array($segundo['etiquetas'] ?? null))) {
        throw new RuntimeException("$rutaSegundo debe tener «herramienta» y «etiquetas».");
    }
    return [$citas, $segundo, leerRevisiones(ARCHIVO_REVISIONES)];
}

/** @param list<string> $argv */
function main(array $argv): int
{
    try {
        $opciones = leerArgumentos($argv);
    } catch (InvalidArgumentException $error) {
        fwrite(STDERR, $error->getMessage() . "\n");
        return 1;
    }
    $modo = $opciones['modo'];
    $minimo = $opciones['minimo'];

    try {
        [$citas, $segundo, $registro] = leerEntradas($opciones['segundo']);
    } catch (RuntimeException | JsonException $error) {
        fwrite(STDERR, 'ERROR  ' . $error->getMessage() . "\n");
        return 1;
    }

    $filasActuales = array_map(static fn (array $par): array => $par[1], $registro['filas']);
    $plan = planearRevisionAutomatica($filasActuales, $citas, $segundo, $minimo, fechaDeHoy()->format('Y-m-d'));
    foreach ($plan['avisos'] as $aviso) {
        echo $aviso . "\n";
    }
    $pendientes = $plan['pendientes'];

    if ($pendientes === 0) {
        echo "El revisor automático no tiene nada que poner ni cambiar.\n";
        return 0;
    }
    if ($modo === 'escribir') {
        try {
            escribirRevisiones(ARCHIVO_REVISIONES, $registro['cabecera'], $plan['filas']);
        } catch (RuntimeException $error) {
            fwrite(STDERR, 'ERROR  ' . $error->getMessage() . "\n");
            return 1;
        }
        echo "$pendientes fila(s) escrita(s) en datos/dinamicos/revisiones.csv.\n";
        return 0;
    }
    echo "$pendientes fila(s) por poner o cambiar" . ($modo === 'comprobar' ? ".\n" : " (con --escribir se escriben).\n");
    return $modo === 'comprobar' ? 1 : 0;
}

exit(main($argv));
