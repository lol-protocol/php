<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición renacentista: una onda con perlas (rinceau) en el friso, y una cartela ovalada en el emblema. */
final class Renacentista extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $h = $zona->alto;
        $cy = $zona->centroY();
        $amplitud = $h * 0.22;

        return self::repetir($zona, $h * 2.4, static function (float $x, float $ancho) use ($h, $cy, $amplitud, $pluma): string {
            // Una perla sobre cada cresta y otra bajo cada seno, fuera de la onda.
            return $pluma->linea(self::onda($x, $ancho, $cy, -$amplitud))
                . $pluma->circulo($x + $ancho / 4, $cy - $amplitud - $h * 0.13, $h * 0.13 - $pluma->grosor / 2)
                . $pluma->circulo($x + 3 * $ancho / 4, $cy + $amplitud + $h * 0.13, $h * 0.13 - $pluma->grosor / 2);
        });
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        return $pluma->cerrada(self::elipse($cx, $cy, $r, $r * 0.72))
            . $pluma->cerrada(self::elipse($cx, $cy, $r * 0.82, $r * 0.58))
            . $pluma->cerrada(self::poligono($cx, $cy, $r * 0.2, 4, 0));
    }
}
