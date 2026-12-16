<?php

declare(strict_types=1);

/**
 * El texto de un extracto guardado, o null si la ruta no existe o se sale de datos/dinamicos/.
 */
function leerExtracto(string $rutaRelativa): ?string
{
    $base = realpath(DATOS_DINAMICOS);
    $real = realpath(DATOS_DINAMICOS . '/' . $rutaRelativa);
    if ($base === false || $real === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) {
        return null;
    }
    return (string) file_get_contents($real);
}

/**
 * Alcance «cita»: «correcto» si al menos dos sitios distintos traen un extracto guardado con el texto exacto.
 *
 * @param array<string, mixed> $cita una cita verificada con texto
 * @return array{string, string} veredicto y nota
 */
function revisarTextoDeCita(array $cita): array
{
    $dominios = [];
    $fallos = [];
    foreach (is_array($cita['fuentes'] ?? null) ? $cita['fuentes'] : [] as $indice => $fuente) {
        $numero = $indice + 1;
        if (!is_array($fuente) || !is_string($fuente['url'] ?? null)) {
            $fallos[] = "la fuente $numero no tiene el formato de una fuente";
            continue;
        }
        $extracto = is_string($fuente['extracto'] ?? null) ? leerExtracto($fuente['extracto']) : null;
        if ($extracto === null) {
            $fallos[] = "la fuente $numero no tiene un extracto guardado que se pueda leer";
        } elseif (!contieneTexto($extracto, (string) $cita['texto'])) {
            $fallos[] = "el extracto de la fuente $numero no contiene el texto exacto";
        } else {
            $dominios[dominioPrincipal($fuente['url'])] = true;
        }
    }
    if (count($dominios) >= 2) {
        return ['correcto', 'El texto exacto está en los extractos de ' . count($dominios) . ' sitios distintos (' . implode(', ', array_keys($dominios)) . ').'];
    }
    return ['dudoso', 'Hacen falta extractos de dos sitios distintos con el texto exacto y hay ' . count($dominios) . ': ' . ($fallos === [] ? 'ninguna fuente' : implode('; ', $fallos)) . '.'];
}
