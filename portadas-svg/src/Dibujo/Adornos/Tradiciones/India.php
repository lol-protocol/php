<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición india: una fila de pétalos de loto en el friso, y el mandala de pétalos en el emblema. */
final class India extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $h = $zona->alto;
        $abajo = $zona->y + $h;

        return self::repetir($zona, $h * 1.1, static function (float $x, float $ancho) use ($h, $abajo, $pluma): string {
            $w = min($ancho, $h * 1.15);
            $x0 = $x + ($ancho - $w) / 2;
            $pintar = static function (float $escala) use ($x0, $w, $abajo, $pluma): string {
                // Arco apuntado: dos arcos de radio `w` que se cortan arriba, en el centro.
                $ancho = $w * $escala;
                $izq = $x0 + ($w - $ancho) / 2;

                return $pluma->linea(self::arco($izq + $ancho, $abajo, $ancho, 180, 240))
                    . $pluma->linea(self::arco($izq, $abajo, $ancho, 300, 360));
            };

            return $pintar(1.0) . $pintar(0.55);
        }) . $pluma->horizontal($zona, $abajo);
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        // Ocho pétalos de loto con su centro.
        return self::alrededor(8, static function (float $grados) use ($cx, $cy, $r, $pluma): string {
            [$x, $y] = self::puntoEn($cx, $cy, 0.55 * $r, $grados);

            return $pluma->cerrada(self::hoja($x, $y, $r * 0.9, $r * 0.32, $grados));
        }) . $pluma->circulo($cx, $cy, $r * 0.2);
    }
}
