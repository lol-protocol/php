<?php

declare(strict_types=1);

use PortadasSvg\Salida\Generador;

/** Pruebas del Generador con piezas ocultas por interruptor. */

return [
    'Generador: sin piezas ocultas, la huella y la salida son las de siempre' => function (): void {
        conCarpeta(function (string $dir): void {
            $libro = libroDeEjemplo(['solapas_mm' => 90]);
            igual(Generador::huella($libro, false), Generador::huella($libro, false, []));
            igual(['portada.svg', 'contratapa.svg', 'lomo.svg', 'sobrelomo.svg', 'medidas.txt'], Generador::escribir($libro, "$dir/sin"));
            verdadero(Generador::sinCambios($libro, "$dir/sin", false), 'recién escrita, la carpeta está al día');
        });
    },

    'Generador: una pieza oculta no se escribe y las demás sí' => function (): void {
        conCarpeta(function (string $dir): void {
            $archivos = Generador::escribir(libroDeEjemplo(), "$dir/oculta", false, ['lomo.svg']);
            igual(['portada.svg', 'contratapa.svg', 'cubierta-completa.svg', 'medidas.txt'], $archivos);
            verdadero(!is_file("$dir/oculta/lomo.svg"), 'lomo.svg no debe existir');
        });
    },

    'Generador: ocultar o mostrar una pieza cambia la huella y obliga a reescribir' => function (): void {
        conCarpeta(function (string $dir): void {
            $libro = libroDeEjemplo();
            Generador::escribir($libro, "$dir/x");
            verdadero(Generador::sinCambios($libro, "$dir/x", false), 'recién escrita, al día');
            verdadero(!Generador::sinCambios($libro, "$dir/x", false, ['lomo.svg']), 'con el lomo oculto ya no está al día');

            Generador::escribir($libro, "$dir/x", false, ['lomo.svg']);
            verdadero(Generador::sinCambios($libro, "$dir/x", false, ['lomo.svg']), 'escrita con el lomo oculto, al día');
            verdadero(!is_file("$dir/x/lomo.svg"), 'el lomo que había de antes se quitó');
            verdadero(!Generador::sinCambios($libro, "$dir/x", false), 'sin ocultar, vuelve a no estar al día');
        });
    },
];
