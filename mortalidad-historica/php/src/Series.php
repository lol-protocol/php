<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Tablas.php';


/**
 * Las series de Londres (Bills of Mortality) y de Inglaterra y Gales: muertes, tasas y años de mortalidad anormal.
 */
final class Series
{

    public function __construct(private readonly Tablas $tablas)
    {
    }

    /**
     * Ver Mortalidad::muertesLondres().
     *
     * @return array{totales: int, viruela: int}|null
     */
    public function muertesLondres(int $anio): ?array
    {
        $m = $this->tablas->londres()[$anio] ?? null;

        return $m === null ? null : ['totales' => $m[0], 'viruela' => $m[1]];
    }

    /**
     * Ver Mortalidad::excesoDeMuertesLondres().
     */
    public function excesoDeMuertesLondres(int $anio, int $ventana = 5): ?float
    {
        $serie = $this->tablas->londres();
        if (!isset($serie[$anio])) {
            return null;
        }
        $vecinos = [];
        for ($a = $anio - $ventana; $a <= $anio + $ventana; $a++) {
            if ($a !== $anio && isset($serie[$a])) {
                $vecinos[] = $serie[$a][0];
            }
        }

        return self::excesoSobreVecinos($serie[$anio][0], $vecinos);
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
        return self::excesoSobreVecinos($serie[$indice][2], $valores);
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

    /**
     * `$valor` entre la mediana de `$vecinos`, o null si hay menos de 4 con dato.
     *
     * @param list<int|float> $vecinos
     */
    private static function excesoSobreVecinos(int|float $valor, array $vecinos): ?float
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
