<?php

declare(strict_types=1);

namespace MortalidadHistorica;

use InvalidArgumentException;
use RuntimeException;

require_once __DIR__ . '/Csv.php';

/**
 * Los coeficientes del modelo log-cuadrático, leídos de datos/modelo_logcuadratico.csv (coeficientes() de modelo.py).
 */
final class Coeficientes
{
    /** @var array<string, array{list<float>, list<float>, list<float>, list<float>}> */
    private array $porSexo = [];

    public function __construct(private readonly string $carpetaDeDatos)
    {
    }

    /**
     * Los coeficientes a, b, c y v de un sexo (T, F o M).
     *
     * @return array{list<float>, list<float>, list<float>, list<float>}
     */
    public function de(string $sexo): array
    {
        if (!in_array($sexo, Modelo::SEXOS, true)) {
            throw new InvalidArgumentException("sexo «{$sexo}»: debe ser uno de " . implode(', ', Modelo::SEXOS));
        }
        if (isset($this->porSexo[$sexo])) {
            return $this->porSexo[$sexo];
        }
        $ax = $bx = $cx = $vx = [];
        $edades = [];
        foreach (Csv::filas("{$this->carpetaDeDatos}/modelo_logcuadratico.csv") as $fila) {
            if ($fila['sexo'] === $sexo) {
                $edades[] = (int) $fila['edad'];
                $ax[] = (float) $fila['ax'];
                $bx[] = (float) $fila['bx'];
                $cx[] = (float) $fila['cx'];
                $vx[] = (float) $fila['vx'];
            }
        }
        if ($edades !== Modelo::EDADES) {
            throw new RuntimeException("modelo_logcuadratico.csv no tiene los 24 grupos de edad para el sexo $sexo");
        }

        return $this->porSexo[$sexo] = [$ax, $bx, $cx, $vx];
    }
}
