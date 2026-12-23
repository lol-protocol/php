<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Tablas.php';
require_once __DIR__ . '/Vecinos.php';

/**
 * Las muertes por año de Londres, 1629-1902 (Bills of Mortality y los registros que las siguieron): consultas_londres.py.
 */
final class Londres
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
        $muertes = $this->tablas->londres()[$anio] ?? null;

        return $muertes === null ? null : ['totales' => $muertes[0], 'viruela' => $muertes[1]];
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

        return Vecinos::exceso($serie[$anio][0], $vecinos);
    }
}
