<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición romana: una arcada de medio punto en el friso, y la corona de laurel en el emblema. */
final class Romana extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, string $color, float $grosor): string
    {
        $abajo = $zona->abajo();
        $base = self::horizontal($zona, $abajo, $color, $grosor);

        return $base . self::repetir($zona, $zona->alto * 1.4, function (float $x, float $ancho) use ($zona, $abajo, $color, $grosor): string {
            $cx = $x + $ancho / 2;
            $r = min($ancho * 0.35, $zona->alto * 0.8);
            $arranque = $zona->y + $r;

            return self::linea(self::arco($cx, $arranque, $r, 180, 360), $color, $grosor)
                . self::linea([[$cx - $r, $arranque], [$cx - $r, $abajo]], $color, $grosor)
                . self::linea([[$cx + $r, $arranque], [$cx + $r, $abajo]], $color, $grosor);
        });
    }

    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        [$grosor, $r] = self::trazoYRadio($radio, $trazo);

        // Doce hojas de laurel, todas inclinadas hacia fuera, alrededor de un círculo.
        return self::alrededor(12, static function (float $grados) use ($cx, $cy, $r, $color, $grosor): string {
            [$x, $y] = self::puntoEn($cx, $cy, 0.74 * $r, $grados);

            return self::linea(self::hoja($x, $y, $r * 0.46, $r * 0.2, $grados + 90 + 30), $color, $grosor, true);
        }) . self::circulo($cx, $cy, $r * 0.34, $color, $grosor);
    }
}
