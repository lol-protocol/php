<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

/** Cómo se dibuja el subtítulo: alto disponible, tamaño máximo (el mínimo es común a todas las plantillas), color y atributos extra. */
final class EstiloDelSubtitulo
{
    /** @param array<string, string> $estilo atributos SVG extra, como `font-style` */
    public function __construct(
        public readonly float $alto,
        public readonly float $max,
        public readonly string $color,
        public readonly array $estilo = [],
    ) {
    }
}
