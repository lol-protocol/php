<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición mesopotámica: la pirámide escalonada (zigurat) en el friso, y la roseta asiria en el emblema. */
final class Mesopotamica extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $h = $zona->alto;
        $abajo = $zona->y + $h;

        return self::repetir($zona, $h * 2.4, static function (float $x, float $w) use ($h, $zona, $abajo, $pluma): string {
            $arriba = $zona->y;

            return $pluma->linea([
                [$x, $abajo], [$x, $abajo - $h / 3], [$x + $w / 6, $abajo - $h / 3], [$x + $w / 6, $abajo - 2 * $h / 3],
                [$x + $w / 3, $abajo - 2 * $h / 3], [$x + $w / 3, $arriba], [$x + 2 * $w / 3, $arriba],
                [$x + 2 * $w / 3, $abajo - 2 * $h / 3], [$x + 5 * $w / 6, $abajo - 2 * $h / 3], [$x + 5 * $w / 6, $abajo - $h / 3],
                [$x + $w, $abajo - $h / 3], [$x + $w, $abajo],
            ]) . $pluma->linea([[$x, $abajo], [$x + $w, $abajo]]);
        });
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        // Ocho pétalos redondos alrededor de un botón central, dentro de un círculo.
        return $pluma->circulo($cx, $cy, $r) . self::alrededor(8, static function (float $grados) use ($cx, $cy, $r, $pluma): string {
            [$x, $y] = self::puntoEn($cx, $cy, 0.6 * $r, $grados);

            return $pluma->cerrada(self::elipse($x, $y, $r * 0.28, $r * 0.13, $grados));
        }) . $pluma->circulo($cx, $cy, $r * 0.2);
    }
}
