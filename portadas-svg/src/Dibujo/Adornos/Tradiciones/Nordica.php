<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición nórdica: dientes de lobo (triángulos anidados) en el friso, y la flor de seis pétalos en el emblema. */
final class Nordica extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, string $color, float $grosor): string
    {
        $h = $zona->alto;
        $abajo = $zona->y + $h;

        return self::repetir($zona, $h * 1.2, static function (float $x, float $ancho) use ($h, $abajo, $zona, $color, $grosor): string {
            $cx = $x + $ancho / 2;

            return self::linea([[$x, $abajo], [$cx, $zona->y], [$x + $ancho, $abajo]], $color, $grosor)
                . self::linea([[$x + $ancho * 0.25, $abajo], [$cx, $zona->y + $h * 0.5], [$x + $ancho * 0.75, $abajo]], $color, $grosor);
        }) . self::horizontal($zona, $abajo, $color, $grosor);
    }

    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        $grosor = self::trazoDe($radio, $trazo);
        $r = $radio - $grosor / 2;

        // Seis círculos de radio mitad, cada uno por el centro del anterior: la flor trazada con compás.
        return self::circulo($cx, $cy, $r, $color, $grosor)
            . self::alrededor(6, static fn (float $grados): string => self::circulo(...[...self::puntoEn($cx, $cy, $r / 2, $grados), $r / 2, $color, $grosor]));
    }
}
