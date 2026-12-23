<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** El intervalo de tamaños de letra (en mm) con el que se prueba un texto: de `max` a `min`, y baja de uno al otro hasta que cabe. */
final class TamanoDeLetra
{
    public function __construct(
        public readonly float $max,
        public readonly float $min,
    ) {
    }
}
