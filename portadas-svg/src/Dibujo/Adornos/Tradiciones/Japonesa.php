<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Pluma;
use PortadasSvg\Dibujo\Rectangulo;

/** Tradición japonesa: círculos enlazados (shippo) en el friso, y un crisantemo sencillo en el emblema. */
final class Japonesa extends Adorno
{
    protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string
    {
        $r = min($zona->alto / 2, $zona->ancho / 2);
        $cy = $zona->centroY();
        // Tantos círculos como caben con un solape de la cuarta parte, repartidos de borde a borde.
        $cuantos = max(1, (int) floor(($zona->ancho - 2 * $r) / ($r * 1.5)) + 1);
        $paso = $cuantos > 1 ? ($zona->ancho - 2 * $r) / ($cuantos - 1) : 0.0;

        $svg = '';
        for ($i = 0; $i < $cuantos; $i++) {
            $svg .= $pluma->circulo($cuantos > 1 ? $zona->x + $r + $i * $paso : $zona->centroX(), $cy, $r - $pluma->grosor / 2);
        }

        return $svg;
    }

    protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string
    {
        $r = $pluma->dentro($radio);

        return $pluma->circulo($cx, $cy, $r) . $pluma->circulo($cx, $cy, $r * 0.28)
            . self::alrededor(16, static fn (float $grados): string => $pluma->linea([self::puntoEn($cx, $cy, $r * 0.42, $grados), self::puntoEn($cx, $cy, $r * 0.88, $grados)]));
    }
}
