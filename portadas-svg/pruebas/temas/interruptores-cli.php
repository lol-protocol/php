<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Cli\Cli;

/** Pruebas del CLI con --interruptores. */

return [
    'Cli: --interruptores no se combina con --comprobar' => function (): void {
        $errores = '';
        $codigo = Cli::ejecutar(['--comprobar', '--interruptores=x'], dirname(__DIR__, 2),
            static function (string $texto): void {
            },
            static function (string $texto) use (&$errores): void {
                $errores .= $texto;
            });
        igual(2, $codigo);
        verdadero(str_contains($errores, '--comprobar no admite --interruptores'), 'dice qué opción sobra');
    },

    'Cli: un interruptor que no se puede leer corta antes de escribir nada' => function (): void {
        conCarpeta(function (string $dir): void {
            $salida = "$dir/salida";
            $codigo = Cli::ejecutar([Rutas::ejemplos(dirname(__DIR__, 2)) . '/cervantes-quijote.json', "--interruptores=$dir/no-existe", "--salida=$salida"],
                dirname(__DIR__, 2),
                static function (string $texto): void {
                },
                static function (string $texto): void {
                });
            igual(2, $codigo);
            verdadero(!is_dir($salida), 'no se creó la carpeta de salida');
        });
    },

    'Cli: con --interruptores, la pieza apagada no sale y el resto sí' => function (): void {
        conCarpeta(function (string $dir): void {
            $carpeta = interruptoresTemporales("$dir/i", ['pos.portadas:lomo' => false]);
            $codigo = Cli::ejecutar([Rutas::ejemplos(dirname(__DIR__, 2)) . '/cervantes-quijote.json', "--interruptores=$carpeta", "--salida=$dir/out"],
                dirname(__DIR__, 2),
                static function (string $texto): void {
                },
                static function (string $texto): void {
                });
            igual(0, $codigo);
            igual([], buscarArchivo("$dir/out", 'lomo.svg'));
            verdadero(count(buscarArchivo("$dir/out", 'portada.svg')) === 1, 'la portada sí se escribió');
        });
    },
];
