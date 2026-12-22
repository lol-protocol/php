<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Libro;

/** El panel donde cae una caja y si cabe dentro de él. */

/**
 * Panel de corte donde cae el centro horizontal de una caja, o null si no cae en ninguno.
 *
 * @param array{x0: float, x1: float, y0: float, y1: float} $caja
 */
function panelDe(Disposicion $medidas, array $caja, Libro $libro): ?Rectangulo
{
    $centro = ($caja['x0'] + $caja['x1']) / 2;
    $nombres = ['contratapa', 'lomo', 'portada'];
    if ($libro->formato->solapas > 0) {
        $nombres[] = 'solapa-contratapa';
        $nombres[] = 'solapa-portada';
    }
    foreach ($nombres as $nombre) {
        $panel = $medidas->pieza($nombre);
        if ($centro >= $panel->x && $centro <= $panel->x + $panel->ancho) {
            return $panel;
        }
    }

    return null;
}

/**
 * Si la caja cabe entera dentro del panel de corte.
 *
 * @param array{x0: float, x1: float, y0: float, y1: float} $caja
 */
function dentro(array $caja, Rectangulo $panel): bool
{
    return $caja['x0'] >= $panel->x - 1e-6 && $caja['x1'] <= $panel->x + $panel->ancho + 1e-6
        && $caja['y0'] >= $panel->y - 1e-6 && $caja['y1'] <= $panel->y + $panel->alto + 1e-6;
}
