<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** La cara con la que se escribe un texto a trazos: su familia, estilo y peso, y la medida de esa misma cara. */
final class LetraDeTrazos
{
    public function __construct(
        public readonly string $familia,
        public readonly string $estilo,
        public readonly int $peso,
        public readonly MedidorConFuente $medida,
    ) {
    }

    /** Identifica la cara, para darle a cada una su letra corta. */
    public function clave(): string
    {
        return "{$this->familia}/{$this->estilo}/{$this->peso}";
    }
}
