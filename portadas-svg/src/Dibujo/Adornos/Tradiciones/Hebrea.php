<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición hebrea: granadas con su corona en el friso, y doce piedras en círculo en el emblema. */
final class Hebrea extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, string $color, float $grosor): string
    {
        $h = $zona->alto;
        $y = $zona->y;

        // Una granada por módulo, y una hoja entre cada una y la siguiente.
        return self::repetir($zona, $h * 2, static function (float $x, float $ancho) use ($h, $y, $color, $grosor): string {
            $cx = $x + $ancho / 2;

            return self::circulo($cx, $y + $h * 0.64, $h * 0.28, $color, $grosor)
                . self::linea([
                    [$cx - 0.14 * $h, $y + 0.37 * $h], [$cx - 0.14 * $h, $y + 0.12 * $h], [$cx - 0.07 * $h, $y + 0.26 * $h], [$cx, $y + 0.08 * $h],
                    [$cx + 0.07 * $h, $y + 0.26 * $h], [$cx + 0.14 * $h, $y + 0.12 * $h], [$cx + 0.14 * $h, $y + 0.37 * $h],
                ], $color, $grosor);
        }, static fn (float $x): string => self::linea(self::hoja($x, $y + $h * 0.64, $h * 0.56, $h * 0.2), $color, $grosor, true));
    }

    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        [$grosor, $r] = self::trazoYRadio($radio, $trazo);

        return self::alrededor(12, static fn (float $grados): string => self::circulo(...[...self::puntoEn($cx, $cy, 0.8 * $r, $grados), $r * 0.17, $color, $grosor]))
            . self::circulo($cx, $cy, $r * 0.5, $color, $grosor) . self::circulo($cx, $cy, $r * 0.16, $color, $grosor, true);
    }
}
