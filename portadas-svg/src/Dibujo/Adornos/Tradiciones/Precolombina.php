<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición precolombina: una escalinata en el friso, y la chakana (la cruz escalonada andina) en el emblema. */
final class Precolombina extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $h = $zona->alto;
        $abajo = $zona->y + $h;

        return self::repetir($zona, $h * 1.8, static function (float $x, float $w) use ($h, $abajo, $zona, $pluma): string {
            return $pluma->linea([
                [$x, $abajo], [$x, $abajo - $h / 4], [$x + $w / 4, $abajo - $h / 4], [$x + $w / 4, $abajo - $h / 2],
                [$x + $w / 2, $abajo - $h / 2], [$x + $w / 2, $abajo - 3 * $h / 4], [$x + 3 * $w / 4, $abajo - 3 * $h / 4],
                [$x + 3 * $w / 4, $zona->y], [$x + $w, $zona->y], [$x + $w, $abajo],
            ]);
        }) . $pluma->horizontal($zona, $abajo);
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);
        $unidad = [
            [-0.2, -1.0], [0.2, -1.0], [0.2, -0.6], [0.6, -0.6], [0.6, -0.2], [1.0, -0.2], [1.0, 0.2], [0.6, 0.2], [0.6, 0.6], [0.2, 0.6],
            [0.2, 1.0], [-0.2, 1.0], [-0.2, 0.6], [-0.6, 0.6], [-0.6, 0.2], [-1.0, 0.2], [-1.0, -0.2], [-0.6, -0.2], [-0.6, -0.6], [-0.2, -0.6],
        ];

        return $pluma->cerrada(array_map(static fn (array $punto): array => [$cx + $punto[0] * $r, $cy + $punto[1] * $r], $unidad))
            . $pluma->circulo($cx, $cy, $r * 0.16);
    }
}
