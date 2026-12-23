<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** Lo que sale de ajustar un texto de varias líneas a su caja: el tamaño de letra con el que cabe y sus líneas. */
final class AjusteDeParrafo
{
    /** @param list<string> $lineas */
    public function __construct(
        public readonly float $tamano,
        public readonly array $lineas,
    ) {
    }
}
