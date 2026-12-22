<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Salida\Generador;
use PortadasSvg\Texto\Anchos;
use PortadasSvg\Texto\Fuentes;

/** Pruebas del texto a trazos: los contornos de las letras y la pieza sin texto ni fuentes. */

return [
    'Los contornos de las letras coinciden con la tabla de anchos' => function (): void {
        foreach ([['serif', 'normal', 400], ['serif', 'italic', 400], ['sans', 'normal', 400], ['sans', 'normal', 700]] as [$familia, $estilo, $peso]) {
            $medida = Anchos::de($familia, $estilo, $peso);
            foreach (['A', 'g', 'ñ', 'Ж', 'ω', ' ', '«', '¿'] as $letra) {
                $contorno = Fuentes::contorno($familia, $estilo, $peso, mb_ord($letra));
                if ($contorno === null) {
                    continue; // la serif no tiene todo (sin griego politónico, por ejemplo)
                }
                aproximado($medida->em($letra), $contorno[0] / 1000);
                verdadero(($letra === ' ') === ($contorno[1] === ''), "el contorno de «{$letra}» " . ($contorno[1] === '' ? 'está vacío' : 'no debería estar vacío'));
            }
        }
        verdadero(Fuentes::contorno('serif', 'normal', 400, mb_ord('A')) !== null, 'la serif no tiene la A');
        igual(null, Fuentes::contorno('serif', 'normal', 400, mb_ord('ა')));
        lanza(InvalidArgumentException::class, fn () => Fuentes::contorno('serif', 'normal', 700, 65));
    },

    'Con el texto a trazos, la pieza no lleva texto ni fuentes y se ve donde estaría el texto' => function (): void {
        conCarpeta(function (string $dir): void {
            $libro = libroDeEjemplo(['subtitulo' => 'Con cursiva', 'contratapa' => "Un texto de contratapa.\n\nOtro párrafo, con ñ.", 'editorial' => 'Editorial', 'plantilla' => 'clasica', 'titulo' => 'Título Ωmega Ж']);
            Generador::escribir($libro, "$dir/trazos", true);
            Generador::escribir($libro, "$dir/fuente");
            foreach (['portada', 'contratapa', 'lomo'] as $pieza) {
                $doc = documentoXml("$dir/trazos/$pieza.svg");
                igual(0, $doc->getElementsByTagName('text')->length);
                igual(0, $doc->getElementsByTagName('style')->length);
                $ids = [];
                foreach ($doc->getElementsByTagName('path') as $camino) {
                    $ids[$camino->getAttribute('id')] = true;
                }
                foreach ($doc->getElementsByTagName('use') as $uso) {
                    verdadero(isset($ids[ltrim($uso->getAttribute('xlink:href'), '#')]), "$pieza: un <use> apunta a un contorno que no está");
                    igual('', $uso->getAttribute('href')); // Inkscape 1.2 solo lee xlink:href: el href suelto sobra
                }
            }
            $portada = documentoXml("$dir/trazos/portada.svg");
            verdadero($portada->getElementsByTagName('use')->length > 20, 'la portada no tiene letras');
            contiene(leer("$dir/trazos/lomo.svg"), 'rotate(90)', 'el lomo no va girado');
            verdadero(filesize("$dir/trazos/lomo.svg") < filesize("$dir/fuente/lomo.svg"), 'el lomo a trazos no pesa menos que con la fuente');

            // El grupo de una línea empieza donde la empezaría el texto: el título centrado queda centrado en la portada.
            $medidas = new Disposicion($libro);
            $zona = $medidas->pieza('portada');
            $centro = $zona->x + $zona->ancho / 2;
            $titulo = null; // la línea de letra más grande
            $mayor = 0.0;
            foreach ($portada->getElementsByTagName('g') as $grupo) {
                if (preg_match('/translate\(([\d.]+) ([\d.]+)\) scale\(([\d.]+)\)/', $grupo->getAttribute('transform'), $m) === 1 && (float) $m[3] > $mayor) {
                    $mayor = (float) $m[3];
                    $titulo = (float) $m[1];
                }
            }
            verdadero($titulo !== null, 'no se encontró la línea del título');
            // Centrado: empieza a la izquierda del centro de la portada, y no tan a la izquierda como el margen.
            verdadero($titulo < $centro && $titulo > $zona->x + 10, "el título empieza en x = $titulo y el centro está en $centro");

            [$codigo] = correrCli(['ejemplos/entradas/platon-apologia.json', '--trazos', "--salida=$dir/cli"]);
            igual(0, $codigo);
            noContiene(leer("$dir/cli/platon-apologia/contratapa.svg"), '<text', 'la salida con --trazos lleva <text>');
        });
    },
];
