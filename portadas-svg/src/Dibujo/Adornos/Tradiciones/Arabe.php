<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición árabe: la estrella de ocho puntas (dos cuadrados cruzados) de la geometría islámica. */
final class Arabe extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $cy = $zona->centroY();
        $r = $zona->alto / 2;

        // Estrellas unidas por rombos pequeños, entre dos filetes.
        $svg = $pluma->horizontal($zona, $zona->y)
            . $pluma->horizontal($zona, $zona->abajo());

        return $svg . self::repetir($zona, $r * 3, static function (float $x, float $ancho) use ($r, $cy, $pluma): string {
            $cx = $x + $ancho / 2;

            return $pluma->cerrada(self::poligono($cx, $cy, $r * 0.85, 4, 0))
                . $pluma->cerrada(self::poligono($cx, $cy, $r * 0.85, 4, 45));
        }, static fn (float $x): string => $pluma->cerrada(self::poligono($x, $cy, $r * 0.3, 4, 0)));
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        return $pluma->cerrada(self::poligono($cx, $cy, $r, 4, 0))
            . $pluma->cerrada(self::poligono($cx, $cy, $r, 4, 45))
            . $pluma->circulo($cx, $cy, $r * 0.5)
            . $pluma->cerrada(self::poligono($cx, $cy, $r * 0.3, 8, 22.5));
    }
}
