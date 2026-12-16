<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Salida\Generador;
use PortadasSvg\Texto\Fuentes;
use PortadasSvg\Texto\OrdenVisual;

/** Pruebas del orden de lectura del texto de derecha a izquierda: alineado, números, espacios y paréntesis. Las funciones auxiliares están en ../ayudas/. */

/**
 * El orden de lectura de estos trozos, con dos palabras de derecha a izquierda («אב» y «גד») entre las conocidas.
 *
 * @param list<string> $trozos
 * @return list<string>
 */
function ordenVisualDe(array $trozos): array
{
    return OrdenVisual::ordenar($trozos, ['אב' => [1, true, []], 'גד' => [1, true, []]]);
}

return [
    'Un párrafo que se lee de derecha a izquierda se alinea al borde derecho de su caja' => function (): void {
        conCarpeta(static function (string $dir): void {
            mkdir("$dir/extra", 0777, true);
            file_put_contents("$dir/extra/rtl.formas.json", json_encode([
                'אב' => [1200, 1, [[0, 0, 'M0 0L100 0L100 -100Z']]],
                'גד' => [1000, 1, [[0, 0, 'M0 0L300 0L300 -100Z']]],
            ], JSON_UNESCAPED_UNICODE));
            try {
                Fuentes::usarExtras("$dir/extra");
                verdadero(OrdenVisual::esDerechaAIzquierda('אב גד'), 'dos palabras de derecha a izquierda');
                verdadero(OrdenVisual::esDerechaAIzquierda('אב Hola'), 'manda la primera palabra con dirección');
                verdadero(!OrdenVisual::esDerechaAIzquierda('Hola אב'), 'empieza en izquierda a derecha');
                verdadero(!OrdenVisual::esDerechaAIzquierda('12 (3)'), 'sin palabras no hay dirección');
                verdadero(!OrdenVisual::esDerechaAIzquierda(''), 'vacío no cuenta');
                Generador::escribir(libroDeEjemplo(['contratapa' => 'אב גד', 'cita' => '']), "$dir/rtl", true);
                Generador::escribir(libroDeEjemplo(['contratapa' => 'Hola mundo']), "$dir/ltr", true);
                $traslado = static function (string $ruta): float {
                    preg_match_all('/translate\(([\d.]+) /', leer($ruta), $m);

                    return $m[1] === [] ? 0.0 : (float) max(array_map('floatval', $m[1]));
                };
                // En la contratapa, el párrafo de derecha a izquierda empieza (en x) más a la derecha que el de izquierda a derecha.
                verdadero($traslado("$dir/rtl/contratapa.svg") > $traslado("$dir/ltr/contratapa.svg"), 'el texto hebreo no se alineó a la derecha');
            } finally {
                Fuentes::usarExtras(Rutas::extras());
            }
        });
    },

    'El bidi ordena números, espacios y paréntesis entre palabras de derecha a izquierda' => function (): void {
        // Un número entre dos palabras se queda entre ellas, y el orden de lectura es de derecha a izquierda.
        igual(['גד', ' ', '12', ' ', 'אב'], ordenVisualDe(['אב', ' ', '12', ' ', 'גד']));
        // Una palabra de izquierda a derecha en medio de un párrafo de derecha a izquierda ocupa su sitio de lectura.
        igual(['גד', ' ', 'Hola', ' ', 'אב'], ordenVisualDe(['אב', ' ', 'Hola', ' ', 'גד']));
        // Los paréntesis se espejan: el que abre queda a la derecha, con la forma del que cierra.
        igual(['(', 'אב', ')'], ordenVisualDe(['(', 'אב', ')']));
        igual(['(', 'גד', ' ', 'אב', ')'], ordenVisualDe(['(', 'אב', ' ', 'גד', ')']));
        // Un párrafo de izquierda a derecha con una palabra hebrea no cambia de sitio sus tramos.
        igual(['Hola', ' ', 'אב', ' ', 'fin'], ordenVisualDe(['Hola', ' ', 'אב', ' ', 'fin']));
        igual(['Hola', ' ', '12'], ordenVisualDe(['Hola', ' ', '12']));
        // Sin palabras de derecha a izquierda no se toca nada, ni siquiera los paréntesis.
        igual(['(', 'a', ')'], ordenVisualDe(['(', 'a', ')']));
    },
];
