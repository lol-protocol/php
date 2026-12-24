<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición medieval europea: el entrelazado de las iniciales y las orlas, y el cuadrilóbulo gótico. */
final class Medieval extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, string $color, float $grosor): string
    {
        $cy = $zona->centroY();
        $amplitud = $zona->alto / 2 - $grosor;

        // Dos ondas en oposición de fase que se cruzan, como una trenza.
        return self::repetir($zona, $zona->alto * 2, static fn (float $x, float $ancho): string => self::linea(self::onda($x, $ancho, $cy, $amplitud), $color, $grosor)
            . self::linea(self::onda($x, $ancho, $cy, -$amplitud), $color, $grosor));
    }

    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        $grosor = self::trazoDe($radio, $trazo);
        $lobulo = ($radio - $grosor / 2) / 2; // cada lóbulo mide la mitad del radio, con su trazo dentro

        return self::alrededor(4, static fn (float $grados): string => self::circulo(...[...self::puntoEn($cx, $cy, $lobulo, $grados), $lobulo, $color, $grosor]))
            . self::circulo($cx, $cy, $lobulo * 0.25, $color, $grosor, true);
    }
}
