<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Salida\Generador;
use PortadasSvg\Texto\Anchos;
use PortadasSvg\Texto\Fuentes;

/** Pruebas de las palabras compuestas de antemano (árabe, hebreo…): medida, puntuación y orden. */

return [
    'Las palabras compuestas de antemano se miden, se encuentran con su puntuación y se ordenan de derecha a izquierda' => function (): void {
        conCarpeta(function (string $dir): void {
            $primera = 'M0 0L100 0L100 -100Z';
            $segunda = 'M0 0L200 0L200 -100Z';
            $tercera = 'M0 0L300 0L300 -100Z';
            $cuarta = 'M0 0L400 0L400 -100Z';
            escribirJson("$dir/extra/rtl.formas.json", [
                'אב' => [1200, 1, [[0, 0, $primera], [600, 0, $segunda]]],
                'גד' => [1000, 1, [[0, 0, $tercera], [500, 0, $cuarta]]],
            ]);
            $id = static fn (string $contorno): string => 'f' . substr(md5($contorno), 0, 8);
            try {
                Fuentes::usarExtras("$dir/extra");
                $medida = Anchos::de('serif', 'normal', 400);

                // El ancho es el de la palabra compuesta, no la suma de sus letras sueltas.
                $espacio = $medida->em(' ');
                aproximado(1.2 + $espacio + 1.0, $medida->em('אב גד'));
                // Los signos pegados se separan para encontrar la palabra.
                igual(['«', 'אב', '».'], Fuentes::trozos('«אב».', Fuentes::formas()));
                igual(['Hola', ' ', 'אב', ' ', 'fin'], Fuentes::trozos('Hola אב fin', Fuentes::formas()));
                aproximado($medida->em('«') + 1.2 + $medida->em('».'), $medida->em('«אב».'));
                igual('', $medida->sinContorno('«אב» גד.'));
                igual('ה', $medida->sinContorno('הה אב')); // una palabra que no está compuesta no se dibuja
                igual([], Generador::avisos(libroDeEjemplo(['titulo' => 'אב גד', 'autor' => 'גד']), true));

                // El lomo escribe «título · autor»: el tramo de derecha a izquierda se invierte dentro de la frase.
                escribirDeEjemplo(['titulo' => 'אב גד', 'autor' => 'Ana'], "$dir/mixta", true);
                $x = static function (string $svg, string $contorno) use ($id): ?float {
                    return preg_match('/<use xlink:href="#' . $id($contorno) . '"[^>]* x="([\d.]+)"/', $svg, $m) === 1 ? (float) $m[1] : null;
                };
                $lomo = leer("$dir/mixta/lomo.svg");
                $alef = $x($lomo, $primera);
                $guimel = $x($lomo, $tercera);
                verdadero($alef !== null && $guimel !== null, 'el lomo no dibuja las palabras');
                verdadero($guimel < $alef, "«גד» (a $guimel) debería quedar a la izquierda de «אב» (a $alef): se leen de derecha a izquierda");

                // Una línea escrita solo con palabras de derecha a izquierda se invierte entera; con varias palabras sueltas, no.
                escribirDeEjemplo(['titulo' => 'Ana', 'autor' => 'אב גד'], "$dir/pura", true);
                $portada = leer("$dir/pura/portada.svg");
                $alef = $x($portada, $primera);
                $guimel = $x($portada, $tercera);
                verdadero($alef !== null && $guimel !== null && $guimel < $alef, 'el autor, de derecha a izquierda, no se invirtió entero');
            } finally {
                Fuentes::usarExtras(Rutas::extras());
            }
            igual([], Fuentes::formas());
        });
    },
];
