<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición celta: parejas de espirales en el friso, y el triskel (tres espirales) en el emblema. */
final class Celta extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $cy = $zona->centroY();

        return self::repetir($zona, $zona->alto * 4, static function (float $x, float $ancho) use ($zona, $cy, $pluma): string {
            $r = min($zona->alto / 2 - $pluma->grosor, $ancho / 4);
            $izquierda = $x + $ancho / 4;
            $derecha = $x + 3 * $ancho / 4;

            // Dos espirales que se dan la espalda unidas por un trazo recto: una S de lado.
            return $pluma->linea(self::espiral($izquierda, $cy, $r, 0, 1.4))
                . $pluma->linea(self::espiral($derecha, $cy, $r, 180, 1.4))
                . $pluma->linea([[$izquierda + $r, $cy], [$derecha - $r, $cy]]);
        });
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);
        $svg = '';
        foreach ([270, 30, 150] as $angulo) {
            [$centroX, $centroY] = self::puntoEn($cx, $cy, 0.55 * $r, $angulo);
            $svg .= $pluma->linea(self::espiral($centroX, $centroY, 0.42 * $r, $angulo + 180, 1.15))
                . $pluma->linea([[$cx, $cy], self::puntoEn($centroX, $centroY, 0.42 * $r, $angulo + 180)]);
        }

        return $svg;
    }
}
