<?php

declare(strict_types=1);

/**
 * El texto de un extracto guardado, o null si la ruta no existe, se sale de datos/dinamicos/ o no es una ruta
 * (realpath() lanza ValueError con un byte NUL).
 */
function leerExtracto(string $rutaRelativa): ?string
{
    if (str_contains($rutaRelativa, "\0")) {
        return null;
    }
    $base = realpath(DATOS_DINAMICOS);
    $real = realpath(DATOS_DINAMICOS . '/' . $rutaRelativa);
    if ($base === false || $real === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) {
        return null;
    }
    return (string) file_get_contents($real);
}

/**
 * Alcance «cita»: «correcto» si al menos dos sitios distintos traen un extracto guardado con el texto exacto. Dos
 * fuentes con el mismo extracto (el mismo archivo o una copia) son un solo texto: la segunda no cuenta como otro sitio.
 *
 * @param array<string, mixed> $cita una cita verificada con texto
 * @return array{string, string} veredicto y nota
 */
function revisarTextoDeCita(array $cita): array
{
    $dominios = [];
    $fallos = [];
    $vistos = []; // huella del extracto => número de la primera fuente que lo trajo
    foreach (is_array($cita['fuentes'] ?? null) ? array_values($cita['fuentes']) : [] as $indice => $fuente) { // array_values: un objeto en vez de una lista también se numera
        $numero = $indice + 1;
        if (!is_array($fuente) || !is_string($fuente['url'] ?? null)) {
            $fallos[] = "la fuente $numero no tiene el formato de una fuente";
            continue;
        }
        $extracto = is_string($fuente['extracto'] ?? null) ? leerExtracto($fuente['extracto']) : null;
        $huella = $extracto === null ? null : hash('sha256', $extracto);
        if ($extracto === null) {
            $fallos[] = "la fuente $numero no tiene un extracto guardado que se pueda leer";
        } elseif (isset($vistos[$huella])) {
            $fallos[] = "el extracto de la fuente $numero es idéntico al de la fuente {$vistos[$huella]}: dos copias de un mismo texto no son dos sitios";
        } elseif (!contieneTexto($extracto, (string) $cita['texto'])) {
            $fallos[] = "el extracto de la fuente $numero no contiene el texto exacto";
        } else {
            $dominios[dominioPrincipal($fuente['url'])] = true;
        }
        if ($huella !== null) {
            $vistos[$huella] ??= $numero;
        }
    }
    if (count($dominios) >= 2) {
        return ['correcto', 'El texto exacto está en los extractos de ' . count($dominios) . ' sitios distintos (' . implode(', ', array_keys($dominios)) . ').'];
    }
    return ['dudoso', 'Hacen falta extractos de dos sitios distintos con el texto exacto y hay ' . count($dominios) . ': ' . ($fallos === [] ? 'ninguna fuente' : implode('; ', $fallos)) . '.'];
}
