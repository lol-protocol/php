<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición persa: el boteh (la gota curvada) en el friso, y el medallón de rayos (shamsa) en el emblema. */
final class Persa extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $h = $zona->alto;
        $cy = $zona->centroY();

        return self::repetir($zona, $h * 2, static function (float $x, float $ancho) use ($h, $cy, $pluma): string {
            $cx = $x + $ancho / 2;
            $gota = [];
            for ($i = 0; $i < self::SEGMENTOS; $i++) {
                $t = 2 * M_PI * $i / self::SEGMENTOS;
                $v = -cos($t); // -1 en la punta, arriba; 1 abajo
                $gota[] = [$cx + 0.4 * $h * sin($t) * sin($t / 2) ** 1.4 - 0.28 * $h * $v, $cy + 0.47 * $h * $v];
            }

            return $pluma->cerrada($gota);
        }, static fn (float $x): string => $pluma->disco($x, $cy, $h * 0.08));
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        return $pluma->cerrada(self::estrella($cx, $cy, $r, $r * 0.78, 16))
            . $pluma->circulo($cx, $cy, $r * 0.55)
            . $pluma->circulo($cx, $cy, $r * 0.22);
    }
}
