<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición hebrea: granadas con su corona en el friso, y doce piedras en círculo en el emblema. */
final class Hebrea extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $h = $zona->alto;
        $y = $zona->y;

        // Una granada por módulo, y una hoja entre cada una y la siguiente.
        return self::repetir($zona, $h * 2, static function (float $x, float $ancho) use ($h, $y, $pluma): string {
            $cx = $x + $ancho / 2;

            return $pluma->circulo($cx, $y + $h * 0.64, $h * 0.28)
                . $pluma->linea([
                    [$cx - 0.14 * $h, $y + 0.37 * $h], [$cx - 0.14 * $h, $y + 0.12 * $h], [$cx - 0.07 * $h, $y + 0.26 * $h], [$cx, $y + 0.08 * $h],
                    [$cx + 0.07 * $h, $y + 0.26 * $h], [$cx + 0.14 * $h, $y + 0.12 * $h], [$cx + 0.14 * $h, $y + 0.37 * $h],
                ]);
        }, static fn (float $x): string => $pluma->cerrada(self::hoja($x, $y + $h * 0.64, $h * 0.56, $h * 0.2)));
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        return self::alrededor(12, static fn (float $grados): string => $pluma->circulo(...[...self::puntoEn($cx, $cy, 0.8 * $r, $grados), $r * 0.17]))
            . $pluma->circulo($cx, $cy, $r * 0.5) . $pluma->disco($cx, $cy, $r * 0.16);
    }
}
