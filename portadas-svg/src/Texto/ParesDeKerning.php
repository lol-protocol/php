<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** Los ajustes de una cara entre pares de letras («AV»), con la letra con acento reducida a su base cuando se ajusta igual. */
final class ParesDeKerning
{
    /**
     * @param array<string, string> $primero letra que va antes en un par => la letra base con la que se ajusta igual («á» => «a»)
     * @param array<string, string> $segundo lo mismo, para la letra que va después
     * @param array<string, int> $pares ajuste de cada par de letras («AV»), en milésimas de em
     */
    public function __construct(
        private readonly array $primero = [],
        private readonly array $segundo = [],
        private readonly array $pares = [],
    ) {
    }

    /** Lo que se acerca (negativo) o se separa la letra `$b` de la `$a` que la precede, en milésimas de em. */
    public function ajuste(string $a, string $b): int
    {
        return $a === '' || $this->pares === [] ? 0 : $this->pares[($this->primero[$a] ?? $a) . ($this->segundo[$b] ?? $b)] ?? 0;
    }
}
