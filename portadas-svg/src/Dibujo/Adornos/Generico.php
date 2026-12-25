<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;

/** Sin tradición, o con una que aún no tiene adorno propio: un rombo y ningún friso. */
final class Generico extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        return '';
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $radio * $this->ocupa();
        $punto = static fn (float $x, float $y): string => Svg::n($x) . ',' . Svg::n($y);

        return Svg::elemento('polygon', [
            'points' => implode(' ', [$punto($cx, $cy - $r), $punto($cx + $r, $cy), $punto($cx, $cy + $r), $punto($cx - $r, $cy)]),
            'fill' => $pluma->color,
        ]);
    }

    public function ocupa(): float
    {
        return 0.5;
    }
}
