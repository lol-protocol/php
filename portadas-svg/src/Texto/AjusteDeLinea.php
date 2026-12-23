<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** Lo que sale de ajustar una sola línea a su ancho: el tamaño de letra con el que cabe y el texto (recortado con «…» si hizo falta). */
final class AjusteDeLinea
{
    public function __construct(
        public readonly float $tamano,
        public readonly string $texto,
    ) {
    }
}
