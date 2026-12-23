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

    /**
     * El valor de `$clave` entre la mediana de los de las claves a ±`$ventana` de ella (sin la propia). `$valorDe($k)`
     * da el número de la clave `$k`, o null si no está en la serie; null si falta `$clave` o hay menos de 4 vecinos con dato.
     *
     * @param callable(int): (int|float|null) $valorDe
     */
    public static function excesoEnVentana(callable $valorDe, int $clave, int $ventana): ?float
    {
        $valor = $valorDe($clave);
        if ($valor === null) {
            return null;
        }
        $vecinos = [];
        for ($k = $clave - $ventana; $k <= $clave + $ventana; $k++) {
            $v = $valorDe($k);
            if ($k !== $clave && $v !== null) {
                $vecinos[] = $v;
            }
        }

        return self::exceso($valor, $vecinos);
    }
}
