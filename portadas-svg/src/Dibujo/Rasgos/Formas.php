<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;

/**
 * Las formas sueltas que casi toda plantilla dibuja: un rectángulo, una línea y el friso de la tradición.
 *
 * Es parte de `Plantilla` (se usa desde ella).
 */
trait Formas
{
    /** Adorno de la tradición del libro. */
    protected function adorno(Libro $libro): Adorno
    {
        return Adorno::de($libro->tradicion);
    }

    /** El friso de la tradición del libro en `zona`; si no tiene adorno propio, lo que se dibuje en su lugar (`alternativa`). */
    protected function frisoOAlternativa(Libro $libro, Rectangulo $zona, string $alternativa): string
    {
        $friso = $this->adorno($libro)->friso($zona, $libro->colores['acento']);

        return $friso === '' ? $alternativa : $friso;
    }

    /** @param array<string, float|int|string> $estilo */
    protected function rectangulo(Rectangulo $zona, array $estilo): string
    {
        return Svg::elemento('rect', ['x' => $zona->x, 'y' => $zona->y, 'width' => $zona->ancho, 'height' => $zona->alto] + $estilo);
    }

    protected function linea(float $x1, float $y1, float $x2, float $y2, string $color, float $grosor): string
    {
        return Svg::elemento('line', ['x1' => $x1, 'y1' => $y1, 'x2' => $x2, 'y2' => $y2, 'stroke' => $color, 'stroke-width' => $grosor]);
    }
}
