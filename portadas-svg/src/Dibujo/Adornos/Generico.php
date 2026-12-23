<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;

/** Sin tradición, o con una que aún no tiene adorno propio: un rombo y ningún friso. */
final class Generico extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, string $color, float $grosor): string
    {
        return '';
    }

    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        $r = $radio * $this->ocupa();
        $punto = static fn (float $x, float $y): string => Svg::n($x) . ',' . Svg::n($y);

        return Svg::elemento('polygon', [
            'points' => implode(' ', [$punto($cx, $cy - $r), $punto($cx + $r, $cy), $punto($cx, $cy + $r), $punto($cx - $r, $cy)]),
            'fill' => $color,
        ]);
    }

    public function ocupa(): float
    {
        return 0.5;
    }
}
