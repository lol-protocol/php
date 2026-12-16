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
