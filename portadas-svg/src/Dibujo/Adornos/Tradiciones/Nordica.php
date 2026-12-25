<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición nórdica: dientes de lobo (triángulos anidados) en el friso, y la flor de seis pétalos en el emblema. */
final class Nordica extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $h = $zona->alto;
        $abajo = $zona->y + $h;

        return self::repetir($zona, $h * 1.2, static function (float $x, float $ancho) use ($h, $abajo, $zona, $pluma): string {
            $cx = $x + $ancho / 2;

            return $pluma->linea([[$x, $abajo], [$cx, $zona->y], [$x + $ancho, $abajo]])
                . $pluma->linea([[$x + $ancho * 0.25, $abajo], [$cx, $zona->y + $h * 0.5], [$x + $ancho * 0.75, $abajo]]);
        }) . $pluma->horizontal($zona, $abajo);
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $radio - $pluma->grosor / 2;

        // Seis círculos de radio mitad, cada uno por el centro del anterior: la flor trazada con compás.
        return $pluma->circulo($cx, $cy, $r)
            . self::alrededor(6, static fn (float $grados): string => $pluma->circulo(...[...self::puntoEn($cx, $cy, $r / 2, $grados), $r / 2]));
    }
}
