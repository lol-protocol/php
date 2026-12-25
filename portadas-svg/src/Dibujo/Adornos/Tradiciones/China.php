<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición china: nubes en espiral (yun wen) en el friso, y un disco bi con su cuadrado en el emblema. */
final class China extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $abajo = $zona->abajo();
        $r = $zona->alto;

        // Cada nube son tres arcos concéntricos sobre la línea de base: una cabeza de nube con su cola.
        return self::repetir($zona, $r * 3.2, function (float $x, float $ancho) use ($r, $abajo, $pluma): string {
            $cx = $x + $ancho * 0.38;
            $r = min($r, $ancho * 0.38); // en una zona muy estrecha, la nube se achica en vez de salirse

            return $pluma->linea(self::arco($cx, $abajo, $r, 180, 360))
                . $pluma->linea(self::arco($cx, $abajo, $r * 0.62, 180, 360))
                . $pluma->linea(self::arco($cx, $abajo, $r * 0.28, 180, 360))
                . $pluma->linea([[$x, $abajo], [$cx - $r, $abajo]])
                . $pluma->linea([[$cx + $r, $abajo], [$x + $ancho, $abajo]]);
        });
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        // Disco bi: dos círculos con un cuadrado girado entre ellos.
        return $pluma->circulo($cx, $cy, $r)
            . $pluma->cerrada(self::poligono($cx, $cy, $r * 0.8, 4, 45))
            . $pluma->circulo($cx, $cy, $r * 0.42);
    }
}
