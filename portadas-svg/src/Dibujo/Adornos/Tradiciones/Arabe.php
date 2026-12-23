<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición árabe: la estrella de ocho puntas (dos cuadrados cruzados) de la geometría islámica. */
final class Arabe extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, string $color, float $grosor): string
    {
        $cy = $zona->centroY();
        $r = $zona->alto / 2;

        // Estrellas unidas por rombos pequeños, entre dos filetes.
        $svg = self::horizontal($zona, $zona->y, $color, $grosor)
            . self::horizontal($zona, $zona->abajo(), $color, $grosor);

        return $svg . self::repetir($zona, $r * 3, static function (float $x, float $ancho) use ($r, $cy, $color, $grosor): string {
            $cx = $x + $ancho / 2;

            return self::linea(self::poligono($cx, $cy, $r * 0.85, 4, 0), $color, $grosor, true)
                . self::linea(self::poligono($cx, $cy, $r * 0.85, 4, 45), $color, $grosor, true);
        }, static fn (float $x): string => self::linea(self::poligono($x, $cy, $r * 0.3, 4, 0), $color, $grosor, true));
    }

    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        [$grosor, $r] = self::trazoYRadio($radio, $trazo);

        return self::linea(self::poligono($cx, $cy, $r, 4, 0), $color, $grosor, true)
            . self::linea(self::poligono($cx, $cy, $r, 4, 45), $color, $grosor, true)
            . self::circulo($cx, $cy, $r * 0.5, $color, $grosor)
            . self::linea(self::poligono($cx, $cy, $r * 0.3, 8, 22.5), $color, $grosor, true);
    }
}
