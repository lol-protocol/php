<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Disposicion;

/** Pruebas de las medidas de la cubierta: solapas, sangrado, lomo y paneles. */

return [
    'Medidas de cubierta con solapas (sobrelomo)' => function (): void {
        $medidas = new Disposicion(libroDeEjemplo(['solapas_mm' => 90]));
        aproximado(461.6, $medidas->anchoTotal); // 2·3 + 2·90 + 2·135 + 5,6
        aproximado(216.0, $medidas->altoTotal);
        aproximado(233.6, $medidas->pieza('portada')->x); // 3 + 90 + 135 + 5,6
        aproximado(275.6, $medidas->vista('cubierta')->ancho); // contratapa, lomo y portada, sin solapas
        aproximado(461.6, $medidas->vista('sobrelomo')->ancho);
    },

    'Medidas sin solapas: el sangrado queda en el borde exterior' => function (): void {
        $medidas = new Disposicion(libroDeEjemplo(['paginas' => 96]));
        aproximado(280.8, $medidas->anchoTotal); // 2·3 + 2·135 + 4,8
        aproximado(0.0, $medidas->vista('contratapa')->x);
        aproximado(138.0, $medidas->vista('contratapa')->ancho); // 3 de sangrado + 135
        aproximado(138.0, $medidas->vista('portada')->ancho);
        aproximado(280.8, $medidas->vista('portada')->x + $medidas->vista('portada')->ancho);
    },

    'El lomo se puede fijar a mano' => function (): void {
        $medidas = new Disposicion(libroDeEjemplo(['lomo_mm' => 7]));
        aproximado(283.0, $medidas->anchoTotal);
    },

    'Los paneles de cada vista' => function (): void {
        $con = new Disposicion(libroDeEjemplo(['solapas_mm' => 90]));
        igual(['contratapa', 'lomo', 'portada'], $con->paneles('cubierta'));
        igual(['solapa-contratapa', 'contratapa', 'lomo', 'portada', 'solapa-portada'], $con->paneles('sobrelomo'));
        igual(['contratapa', 'lomo', 'portada'], (new Disposicion(libroDeEjemplo()))->paneles('sobrelomo'));
        lanza(InvalidArgumentException::class, fn () => $con->paneles('inexistente'));
    },
];
