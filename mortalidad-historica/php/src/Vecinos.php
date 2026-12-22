<?php

declare(strict_types=1);

namespace MortalidadHistorica;

/**
 * Lo que comparten las series de Londres y de Inglaterra: un valor frente a la mediana de sus vecinos.
 */
final class Vecinos
{
    /**
     * `$valor` entre la mediana de `$vecinos`, o null si hay menos de 4 con dato.
     *
     * @param list<int|float> $vecinos
     */
    public static function exceso(int|float $valor, array $vecinos): ?float
    {
        if (count($vecinos) < 4) {
            return null;
        }
        sort($vecinos);
        $mitad = intdiv(count($vecinos), 2);
        $mediana = count($vecinos) % 2 === 1 ? $vecinos[$mitad] : ($vecinos[$mitad - 1] + $vecinos[$mitad]) / 2;

        return $valor / $mediana;
    }
}
