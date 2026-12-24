<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Rectangulo;

/** Pruebas de Rectangulo: sus bordes, su centro y el rectángulo que queda al meterse un margen. */

return [
    'Un rectángulo da sus bordes y su centro, y se mete por los cuatro lados' => function (): void {
        $caja = new Rectangulo(10.0, 20.0, 30.0, 50.0);
        igual([25.0, 45.0, 40.0, 70.0], [$caja->centroX(), $caja->centroY(), $caja->derecha(), $caja->abajo()]);

        $dentro = $caja->dentro(4.0);
        igual([14.0, 24.0, 22.0, 42.0], [$dentro->x, $dentro->y, $dentro->ancho, $dentro->alto]);
        igual([$caja->centroX(), $caja->centroY()], [$dentro->centroX(), $dentro->centroY()]);
    },
];
