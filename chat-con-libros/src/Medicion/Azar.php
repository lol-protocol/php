<?php
declare(strict_types=1);

namespace ChatLibros\Medicion;

/** Números al azar que se repiten con la misma semilla, iguales en toda versión de PHP de 64 bits (xorshift de 32 bits). */
final class Azar
{
    private int $estado;

    public function __construct(int $semilla)
    {
        $this->estado = ($semilla & 0x7FFFFFFF) ?: 0x9E3779B9; // con estado 0, xorshift da siempre 0
    }

    /** Un entero de 0 a $tope - 1. */
    public function siguiente(int $tope): int
    {
        $x = $this->estado;
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $this->estado = $x & 0xFFFFFFFF;
        return $this->estado % $tope;
    }

    /**
     * La lista en otro orden (Fisher-Yates).
     *
     * @template T
     * @param list<T> $lista
     * @return list<T>
     */
    public function barajar(array $lista): array
    {
        for ($i = count($lista) - 1; $i > 0; $i--) {
            $j = $this->siguiente($i + 1);
            [$lista[$i], $lista[$j]] = [$lista[$j], $lista[$i]];
        }
        return array_values($lista);
    }
}
