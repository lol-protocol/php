<?php

declare(strict_types=1);

/**
 * Lee un archivo JSON como arreglo.
 *
 * @return array<string, mixed>
 * @throws RuntimeException si el archivo no se puede leer o no es JSON válido (siempre RuntimeException, con la ruta,
 *         para que los scripts de bin/ la muestren en vez de morir con una traza)
 */
function leerJson(string $ruta): array
{
    $contenido = is_file($ruta) ? @file_get_contents($ruta) : false;
    if ($contenido === false) {
        throw new RuntimeException("No se pudo leer $ruta");
    }
    try {
        return json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new RuntimeException("$ruta no es JSON válido: " . $error->getMessage(), 0, $error);
    }
}
