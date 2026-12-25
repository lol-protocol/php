<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición medieval europea: el entrelazado de las iniciales y las orlas, y el cuadrilóbulo gótico. */
final class Medieval extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $cy = $zona->centroY();
        $amplitud = $zona->alto / 2 - $pluma->grosor;

        // Dos ondas en oposición de fase que se cruzan, como una trenza.
        return self::repetir($zona, $zona->alto * 2, static fn (float $x, float $ancho): string => $pluma->linea(self::onda($x, $ancho, $cy, $amplitud))
            . $pluma->linea(self::onda($x, $ancho, $cy, -$amplitud)));
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $lobulo = ($radio - $pluma->grosor / 2) / 2; // cada lóbulo mide la mitad del radio, con su trazo dentro

        return self::alrededor(4, static fn (float $grados): string => $pluma->circulo(...[...self::puntoEn($cx, $cy, $lobulo, $grados), $lobulo]))
            . $pluma->disco($cx, $cy, $lobulo * 0.25);
    }
}
