<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición europea moderna: un filete con rombos en el friso, y una estrella de cuatro puntas en el emblema. */
final class Moderna extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, string $color, float $grosor): string
    {
        $cy = $zona->centroY();
        $r = $zona->alto * 0.28;

        return self::horizontal($zona, $cy, $color, $grosor)
            . self::repetir($zona, $zona->alto * 3, static function (float $x, float $ancho) use ($cy, $r, $color, $grosor): string {
                return self::linea(self::poligono($x + $ancho / 2, $cy, $r, 4, 0), $color, $grosor, true);
            });
    }

    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        [$grosor, $r] = self::trazoYRadio($radio, $trazo);

        return self::linea(self::estrella($cx, $cy, $r, $r * 0.22, 4, -90), $color, $grosor, true) . self::circulo($cx, $cy, $r * 0.55, $color, $grosor);
    }
}
