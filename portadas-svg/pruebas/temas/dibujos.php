<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Generico;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Registro;
use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Catalogo;

/** Pruebas de que los dibujos no se pisen ni se salgan, y de la marca de agua de la contratapa. */

return [
    'Ningún texto se pisa con otro texto ni con los adornos' => function (): void {
        $pisan = [];
        foreach (librosParaGeometria() as $libro) {
            $plantilla = Plantilla::crear($libro->plantilla);
            $cuerpo = $plantilla->dibujar($libro, new Disposicion($libro));
            $cajas = cajasDeTexto($cuerpo, $plantilla);
            $adornos = adornos($cuerpo);
            foreach ($cajas as $indice => $caja) {
                $donde = "{$libro->plantilla}, solapas {$libro->formato->solapas}, título «{$libro->textos->titulo}»";
                foreach (array_slice($cajas, $indice + 1) as $otra) {
                    if (seSolapan($caja, $otra)) {
                        $pisan[] = "$donde: «{$caja['texto']}» con «{$otra['texto']}»";
                    }
                }
                foreach ($adornos as $adorno) {
                    if (seSolapan($caja, $adorno)) {
                        $pisan[] = "$donde: «{$caja['texto']}» con {$adorno['texto']}";
                    }
                }
            }
        }
        sinHallazgos($pisan, 'textos que se pisan', 8);
    },

    'Los adornos caben en la zona que se les da, sea cual sea' => function (): void {
        $fuera = [];
        foreach (array_column(Catalogo::tradiciones(), 'slug') as $tradicion) {
            $adorno = Adorno::de($tradicion);
            foreach ([[36.0, 6.0], [36.0, 4.0], [99.0, 5.0], [17.3, 4.0], [4.0, 5.0]] as [$ancho, $alto]) {
                $zona = new Rectangulo(10.0, 20.0, $ancho, $alto);
                $dibujo = $adorno->friso($zona, '#000000');
                verdadero($dibujo !== '', "$tradicion no dibuja friso");
                foreach (adornos($dibujo) as $caja) {
                    // Un grosor de tolerancia: los trazos son líneas con ancho y no cuentan como relleno.
                    if ($caja['x0'] < $zona->x - 0.5 || $caja['x1'] > $zona->x + $ancho + 0.5 || $caja['y0'] < $zona->y - 0.5 || $caja['y1'] > $zona->y + $alto + 0.5) {
                        $fuera[] = sprintf('friso %s %gx%g: x %.2f–%.2f, y %.2f–%.2f', $tradicion, $ancho, $alto, $caja['x0'], $caja['x1'], $caja['y0'], $caja['y1']);
                        break;
                    }
                }
            }
            foreach ([2.0, 4.4, 9.0] as $radio) {
                foreach (adornos($adorno->emblema(50.0, 60.0, $radio, '#000000')) as $caja) {
                    if ($caja['x0'] < 50.0 - $radio - 0.3 || $caja['x1'] > 50.0 + $radio + 0.3 || $caja['y0'] < 60.0 - $radio - 0.3 || $caja['y1'] > 60.0 + $radio + 0.3) {
                        $fuera[] = sprintf('emblema %s de radio %g: x %.2f–%.2f, y %.2f–%.2f', $tradicion, $radio, $caja['x0'], $caja['x1'], $caja['y0'], $caja['y1']);
                        break;
                    }
                }
            }
        }
        sinHallazgos($fuera, 'adornos fuera de su zona');
    },

    'Cada tradición del catálogo tiene su adorno, y cada adorno su tradición' => function (): void {
        $catalogo = array_column(Catalogo::tradiciones(), 'slug');
        igual([], array_values(array_diff($catalogo, array_keys(Registro::CLASES))));
        igual([], array_values(array_diff(array_keys(Registro::CLASES), $catalogo)));
        foreach (Registro::CLASES as $tradicion => $clase) {
            igual($clase, Adorno::de($tradicion)::class);
        }
    },

    'Sin adorno propio, la plantilla conserva su rombo y su raya' => function (): void {
        igual(Generico::class, Adorno::de(null)::class);
        igual(Generico::class, Adorno::de('inventada')::class);
        igual('', Adorno::de(null)->friso(new Rectangulo(0.0, 0.0, 36.0, 6.0), '#000000'));
        $sin = svgDeEjemplo([], 'contratapa');
        $con = svgDeEjemplo(['tradicion' => 'griega'], 'contratapa');
        verdadero(str_contains($sin, '<line') && !str_contains($sin, '<polyline'), 'sin tradición, la contratapa lleva su raya');
        verdadero(str_contains($con, '<polyline') && !str_contains($con, '<line'), 'con tradición, el friso sustituye a la raya');
    },

    'La contratapa corta lleva el emblema de la tradición como marca de agua, y la larga no' => function (): void {
        $marca = static fn (string $contratapa, bool $griega): bool => str_contains(svgDeEjemplo(['contratapa' => $contratapa] + ($griega ? ['tradicion' => 'griega'] : []), 'contratapa'), '<g opacity="0.3">');
        verdadero($marca('Un texto corto.', true), 'la contratapa corta no lleva marca de agua');
        verdadero(!$marca(str_repeat('Un texto largo que llega muy abajo. ', 60), true), 'la contratapa larga lleva marca de agua y pisaría el texto');
        verdadero(!$marca('Un texto corto.', false), 'sin tradición no hay marca de agua');
    },
];
