<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

/** Cómo se dibuja el autor: tamaños de letra (de `max` a `min`, en mm), espaciado entre letras, color y atributos extra del texto. */
final class EstiloDelAutor
{
    /** @param array<string, float|int|string> $estilo atributos SVG extra, como `font-weight` */
    public function __construct(
        public readonly float $max,
        public readonly float $min,
        public readonly float $espaciado,
        public readonly string $color,
        public readonly array $estilo = [],
    ) {
    }
}
