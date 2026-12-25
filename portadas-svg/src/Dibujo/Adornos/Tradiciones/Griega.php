<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición griega: el meandro, la greca de espirales cuadradas que rodeaba los vasos y los templos. */
final class Griega extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $celda = $zona->alto / 6;
        $y = $zona->y;
        $abajo = $zona->abajo();

        // Cada módulo es una espiral cuadrada de 6 celdas de lado; entre una y otra corre la línea de base.
        return self::repetir($zona, $celda * 7, static function (float $x, float $ancho) use ($celda, $y, $abajo, $pluma): string {
            $c = $ancho / 7; // el módulo se estira a lo ancho, no a lo alto
            $h = $celda;

            return $pluma->linea([
                [$x, $abajo], [$x, $y], [$x + 6 * $c, $y], [$x + 6 * $c, $abajo],
                [$x + 2 * $c, $abajo], [$x + 2 * $c, $y + 2 * $h], [$x + 4 * $c, $y + 2 * $h], [$x + 4 * $c, $y + 4 * $h],
            ]) . $pluma->linea([[$x + 6 * $c, $abajo], [$x + 7 * $c, $abajo]]);
        });
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $lado = $radio * 2 * 0.9;
        $x = $cx - $lado / 2;
        $y = $cy - $lado / 2;
        $c = $lado / 6;

        // La misma espiral cuadrada del friso, sola, dentro de un marco.
        return $pluma->cerrada([[$x, $y], [$x + $lado, $y], [$x + $lado, $y + $lado], [$x, $y + $lado]])
            . $pluma->linea([
                [$x + $c, $y + 5 * $c], [$x + $c, $y + $c], [$x + 5 * $c, $y + $c], [$x + 5 * $c, $y + 5 * $c],
                [$x + 2.5 * $c, $y + 5 * $c], [$x + 2.5 * $c, $y + 2.5 * $c], [$x + 3.5 * $c, $y + 2.5 * $c], [$x + 3.5 * $c, $y + 3.5 * $c],
            ]);
    }
}
