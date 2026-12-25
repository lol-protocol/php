<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición europea moderna: un filete con rombos en el friso, y una estrella de cuatro puntas en el emblema. */
final class Moderna extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $cy = $zona->centroY();
        $r = $zona->alto * 0.28;

        return $pluma->horizontal($zona, $cy)
            . self::repetir($zona, $zona->alto * 3, static function (float $x, float $ancho) use ($cy, $r, $pluma): string {
                return $pluma->cerrada(self::poligono($x + $ancho / 2, $cy, $r, 4, 0));
            });
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        return $pluma->cerrada(self::estrella($cx, $cy, $r, $r * 0.22, 4, -90)) . $pluma->circulo($cx, $cy, $r * 0.55);
    }
}
