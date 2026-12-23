<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

/** Rectángulo en milímetros, con el origen arriba a la izquierda, como en SVG. */
final class Rectangulo
{
    public function __construct(
        public readonly float $x,
        public readonly float $y,
        public readonly float $ancho,
        public readonly float $alto,
    ) {
    }

    public function centroX(): float
    {
        return $this->x + $this->ancho / 2;
    }

    public function centroY(): float
    {
        return $this->y + $this->alto / 2;
    }

    /** La x de su borde derecho. */
    public function derecha(): float
    {
        return $this->x + $this->ancho;
    }

    /** La y de su borde inferior. */
    public function abajo(): float
    {
        return $this->y + $this->alto;
    }

    /** El rectángulo que queda al meterse `$margen` mm por cada lado. */
    public function dentro(float $margen): self
    {
        return new self($this->x + $margen, $this->y + $margen, $this->ancho - 2 * $margen, $this->alto - 2 * $margen);
    }
}
