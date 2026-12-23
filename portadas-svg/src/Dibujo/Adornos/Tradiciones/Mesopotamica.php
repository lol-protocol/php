<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición mesopotámica: la pirámide escalonada (zigurat) en el friso, y la roseta asiria en el emblema. */
final class Mesopotamica extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, string $color, float $grosor): string
    {
        $h = $zona->alto;
        $abajo = $zona->y + $h;

        return self::repetir($zona, $h * 2.4, static function (float $x, float $w) use ($h, $zona, $abajo, $color, $grosor): string {
            $arriba = $zona->y;

            return self::linea([
                [$x, $abajo], [$x, $abajo - $h / 3], [$x + $w / 6, $abajo - $h / 3], [$x + $w / 6, $abajo - 2 * $h / 3],
                [$x + $w / 3, $abajo - 2 * $h / 3], [$x + $w / 3, $arriba], [$x + 2 * $w / 3, $arriba],
                [$x + 2 * $w / 3, $abajo - 2 * $h / 3], [$x + 5 * $w / 6, $abajo - 2 * $h / 3], [$x + 5 * $w / 6, $abajo - $h / 3],
                [$x + $w, $abajo - $h / 3], [$x + $w, $abajo],
            ], $color, $grosor) . self::linea([[$x, $abajo], [$x + $w, $abajo]], $color, $grosor);
        });
    }

    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        [$grosor, $r] = self::trazoYRadio($radio, $trazo);

        // Ocho pétalos redondos alrededor de un botón central, dentro de un círculo.
        return self::circulo($cx, $cy, $r, $color, $grosor) . self::alrededor(8, static function (float $grados) use ($cx, $cy, $r, $color, $grosor): string {
            [$x, $y] = self::puntoEn($cx, $cy, 0.6 * $r, $grados);

            return self::linea(self::elipse($x, $y, $r * 0.28, $r * 0.13, $grados), $color, $grosor, true);
        }) . self::circulo($cx, $cy, $r * 0.2, $color, $grosor);
    }
}
