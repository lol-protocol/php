<?php

declare(strict_types=1);

use PortadasSvg\Cli\PiezasSegunInterruptores;

/** Pruebas de PiezasSegunInterruptores: qué piezas oculta cada interruptor. */

return [
    'PiezasSegunInterruptores: el estado de fábrica no oculta nada' => function (): void {
        conCarpeta(function (string $dir): void {
            igual([], PiezasSegunInterruptores::ocultas(interruptoresTemporales("$dir/i", [])));
        });
    },

    'PiezasSegunInterruptores: una opción apagada oculta solo su pieza' => function (): void {
        conCarpeta(function (string $dir): void {
            $carpeta = interruptoresTemporales("$dir/i", ['pos.portadas:lomo' => false]);
            igual(['lomo.svg'], PiezasSegunInterruptores::ocultas($carpeta));
        });
    },

    'PiezasSegunInterruptores: apagar la función oculta todas las piezas' => function (): void {
        conCarpeta(function (string $dir): void {
            $carpeta = interruptoresTemporales("$dir/i", ['pos.portadas' => false]);
            igual(['portada.svg', 'contratapa.svg', 'lomo.svg', 'cubierta-completa.svg', 'sobrelomo.svg'], PiezasSegunInterruptores::ocultas($carpeta));
        });
    },

    'PiezasSegunInterruptores: la cubierta completa y el sobrelomo son la misma opción' => function (): void {
        conCarpeta(function (string $dir): void {
            $carpeta = interruptoresTemporales("$dir/i", ['pos.portadas:cubierta-completa' => false]);
            igual(['cubierta-completa.svg', 'sobrelomo.svg'], PiezasSegunInterruptores::ocultas($carpeta));
        });
    },

    'PiezasSegunInterruptores: sin código de interruptores, error claro' => function (): void {
        conCarpeta(function (string $dir): void {
            lanza(RuntimeException::class, fn () => PiezasSegunInterruptores::ocultas("$dir/no-existe"));
        });
    },
];
