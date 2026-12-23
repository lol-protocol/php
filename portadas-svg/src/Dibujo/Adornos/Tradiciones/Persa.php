<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición persa: el boteh (la gota curvada) en el friso, y el medallón de rayos (shamsa) en el emblema. */
final class Persa extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, string $color, float $grosor): string
    {
        $h = $zona->alto;
        $cy = $zona->centroY();

        return self::repetir($zona, $h * 2, static function (float $x, float $ancho) use ($h, $cy, $color, $grosor): string {
            $cx = $x + $ancho / 2;
            $gota = [];
            for ($i = 0; $i < self::SEGMENTOS; $i++) {
                $t = 2 * M_PI * $i / self::SEGMENTOS;
                $v = -cos($t); // -1 en la punta, arriba; 1 abajo
                $gota[] = [$cx + 0.4 * $h * sin($t) * sin($t / 2) ** 1.4 - 0.28 * $h * $v, $cy + 0.47 * $h * $v];
            }

            return self::linea($gota, $color, $grosor, true);
        }, static fn (float $x): string => self::circulo($x, $cy, $h * 0.08, $color, $grosor, true));
    }

    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        [$grosor, $r] = self::trazoYRadio($radio, $trazo);

        return self::linea(self::estrella($cx, $cy, $r, $r * 0.78, 16), $color, $grosor, true)
            . self::circulo($cx, $cy, $r * 0.55, $color, $grosor)
            . self::circulo($cx, $cy, $r * 0.22, $color, $grosor);
    }
}
