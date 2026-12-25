<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición romana: una arcada de medio punto en el friso, y la corona de laurel en el emblema. */
final class Romana extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $abajo = $zona->abajo();
        $base = $pluma->horizontal($zona, $abajo);

        return $base . self::repetir($zona, $zona->alto * 1.4, function (float $x, float $ancho) use ($zona, $abajo, $pluma): string {
            $cx = $x + $ancho / 2;
            $r = min($ancho * 0.35, $zona->alto * 0.8);
            $arranque = $zona->y + $r;

            return $pluma->linea(self::arco($cx, $arranque, $r, 180, 360))
                . $pluma->linea([[$cx - $r, $arranque], [$cx - $r, $abajo]])
                . $pluma->linea([[$cx + $r, $arranque], [$cx + $r, $abajo]]);
        });
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        // Doce hojas de laurel, todas inclinadas hacia fuera, alrededor de un círculo.
        return self::alrededor(12, static function (float $grados) use ($cx, $cy, $r, $pluma): string {
            [$x, $y] = self::puntoEn($cx, $cy, 0.74 * $r, $grados);

            return $pluma->cerrada(self::hoja($x, $y, $r * 0.46, $r * 0.2, $grados + 90 + 30));
        }) . $pluma->circulo($cx, $cy, $r * 0.34);
    }
}
