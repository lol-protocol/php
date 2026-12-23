<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

/** Cómo se dibuja el título de la portada: tamaños de letra (de `max` a `min`, en mm), color y atributos extra del texto. */
final class EstiloDelTitulo
{
    /** @param array<string, string> $estilo atributos SVG extra, como `font-weight` */
    public function __construct(
        public readonly float $max,
        public readonly float $min,
        public readonly string $color,
        public readonly array $estilo = [],
    ) {
    }
}
