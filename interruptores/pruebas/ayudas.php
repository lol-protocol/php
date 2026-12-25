<?php

declare(strict_types=1);

// Lo que comparten las dos suites (ejecutar.php y panel.php): comprobar y la carpeta temporal.

function comprobar(string $nombre, bool $ok, string $detalle = ''): void
{
    global $fallos, $pasadas;
    if ($ok) {
        $pasadas++;
        return;
    }
    $fallos++;
    echo "FALLA: $nombre" . ($detalle !== '' ? " ($detalle)" : '') . "\n";
}

/** Una carpeta temporal nueva, para no tocar var/ del repo. */
function crearTemporal(string $prefijo): string
{
    $carpeta = sys_get_temp_dir() . "/{$prefijo}-" . bin2hex(random_bytes(4));
    mkdir($carpeta, 0775, true);
    return $carpeta;
}

/** Borra la carpeta temporal y los archivos que tiene dentro. */
function borrarTemporal(string $carpeta): void
{
    foreach (glob($carpeta . '/*') ?: [] as $archivo) {
        @unlink($archivo);
    }
    @rmdir($carpeta);
}
