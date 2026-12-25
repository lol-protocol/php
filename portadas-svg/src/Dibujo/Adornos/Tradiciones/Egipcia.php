<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición egipcia: flores de loto en el friso, y el disco solar con alas en el emblema. */
final class Egipcia extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $h = $zona->alto;
        $abajo = $zona->y + $h;
        $base = $pluma->horizontal($zona, $abajo);

        return $base . self::repetir($zona, $h * 2.2, static function (float $x, float $ancho) use ($h, $abajo, $pluma): string {
            $cx = $x + $ancho / 2;
            // Tres pétalos de loto: el del centro derecho y los dos de los lados abiertos.
            return $pluma->cerrada(self::hoja($cx, $abajo - $h * 0.5, $h * 0.9, $h * 0.32, 90))
                . $pluma->cerrada(self::hoja($cx - $h * 0.3, $abajo - $h * 0.42, $h * 0.76, $h * 0.28, 90 - 25))
                . $pluma->cerrada(self::hoja($cx + $h * 0.3, $abajo - $h * 0.42, $h * 0.76, $h * 0.28, 90 + 25));
        }, static fn (float $x): string => $pluma->disco($x, $abajo - $h * 0.5, $h * 0.07));
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);
        $svg = $pluma->circulo($cx, $cy, $r * 0.27);
        foreach ([-1, 1] as $lado) {
            // Tres plumas por ala, que suben hacia la punta.
            foreach ([0, 1, 2] as $fila) {
                $puntos = [];
                for ($i = 0; $i <= 12; $i++) {
                    $t = $i / 12;
                    $puntos[] = [$cx + $lado * (0.36 + 0.64 * $t) * $r, $cy + ($fila - 1) * 0.2 * $r * (1 + 0.6 * $t) - 0.45 * $r * $t * $t];
                }
                $svg .= $pluma->linea($puntos);
            }
        }

        return $svg;
    }
}
