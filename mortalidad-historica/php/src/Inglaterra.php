<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Tablas.php';
require_once __DIR__ . '/Vecinos.php';

/**
 * Las tasas de natalidad y mortalidad de Inglaterra y Gales, 1541-2015, y sus años de mortalidad anormal: consultas_londres.py.
 */
final class Inglaterra
{
    public function __construct(private readonly Tablas $tablas)
    {
    }

    /**
     * Ver Mortalidad::tasasInglaterra().
     *
     * @return array{natalidad: float, mortalidad: float}|null
     */
    public function tasasInglaterra(int $anio): ?array
    {
        foreach ($this->tablas->inglaterra() as [$a, $natalidad, $mortalidad]) {
            if ($a === $anio) {
                return ['natalidad' => $natalidad, 'mortalidad' => $mortalidad];
            }
        }

        return null;
    }

    /**
     * Ver Mortalidad::excesoDeMortalidadInglaterra().
     */
    public function excesoDeMortalidadInglaterra(int $anio, int $vecinos = 2): ?float
    {
        $serie = $this->tablas->inglaterra();
        $indice = null;
        foreach ($serie as $i => [$a]) {
            if ($a === $anio) {
                $indice = $i;
                break;
            }
        }
        if ($indice === null) {
            return null;
        }
        $valores = [];
        for ($j = $indice - $vecinos; $j <= $indice + $vecinos; $j++) {
            if ($j !== $indice && isset($serie[$j])) {
                $valores[] = $serie[$j][2];
            }
        }
        return Vecinos::exceso($serie[$indice][2], $valores);
    }

    /**
     * Ver Mortalidad::aniosDeMortalidadAnormalInglaterra().
     *
     * @return list<array{anio: int, exceso: float}>
     */
    public function aniosDeMortalidadAnormalInglaterra(float $umbral = 1.15): array
    {
        $resultado = [];
        foreach ($this->tablas->inglaterra() as [$a]) {
            $exceso = $this->excesoDeMortalidadInglaterra($a);
            if ($exceso !== null && $exceso >= $umbral) {
                $resultado[] = ['anio' => $a, 'exceso' => $exceso];
            }
        }

        return $resultado;
    }
}
