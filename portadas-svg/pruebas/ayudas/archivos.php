<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Archivos;

/** Archivos y carpetas temporales de las pruebas. */

/** El contenido de un archivo como texto: falla si no se puede leer, en lugar de dar `false`. */
function leer(string $ruta): string
{
    $contenido = file_get_contents($ruta);
    if ($contenido === false) {
        throw new RuntimeException("No se pudo leer $ruta.");
    }

    return $contenido;
}

function conCarpeta(callable $cuerpo): void
{
    $dir = sys_get_temp_dir() . '/portadas-svg-prueba-' . bin2hex(random_bytes(4));
    mkdir($dir, 0777, true);
    try {
        $cuerpo($dir);
    } finally {
        Archivos::borrarDirectorio($dir);
    }
}

/** Escribe un archivo, con las carpetas que le falten, y devuelve su ruta. */
function escribirArchivo(string $ruta, string $contenido): string
{
    if (!is_dir(dirname($ruta))) {
        mkdir(dirname($ruta), 0777, true);
    }
    file_put_contents($ruta, $contenido);

    return $ruta;
}

/**
 * Escribe un JSON (con sus carpetas) y devuelve su ruta.
 *
 * @param array<mixed> $datos
 */
function escribirJson(string $ruta, array $datos): string
{
    return escribirArchivo($ruta, json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

/** Un SVG mínimo y válido, para logos e imágenes de prueba; `$dentro` reemplaza al cuadrado. */
function svgMinimo(string $dentro = '<rect width="10" height="10"/>'): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10">' . $dentro . '</svg>';
}
