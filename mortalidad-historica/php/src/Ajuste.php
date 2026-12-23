<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Modelo.php';

/**
 * Ajusta el modelo log-cuadrático a una mortalidad de 0 a 5 años y una esperanza de vida al nacer: el k y el perfil
 * (modelo_ajuste.py). La tabla en sí está en Modelo.php.
 */
final class Ajuste
{
    public function __construct(private readonly Modelo $modelo)
    {
    }

    /** El k para el que la tabla del modelo tiene esperanza de vida al nacer `$e0`, o null si no existe en (-10, 10). */
    public function resolverK(float $q5, float $e0, string $sexo = 'T'): ?float
    {
        $errorDeE0 = fn (float $k): float => $this->modelo->tabla($q5, $k, $sexo)[1][0] - $e0;
        $bajo = -10.0;
        $alto = 10.0;
        if (!($errorDeE0($bajo) > 0 && 0 > $errorDeE0($alto))) {
            return null;
        }
        for ($i = 0; $i < 50; $i++) {
            $medio = ($bajo + $alto) / 2;
            if ($errorDeE0($medio) > 0) {
                $bajo = $medio;
            } else {
                $alto = $medio;
            }
        }

        return ($bajo + $alto) / 2;
    }

    /**
     * [l, e] del modelo para esa mortalidad de 0 a 5 años (por mil) y esa esperanza al nacer, o null si no las puede cuadrar.
     *
     * @return array{list<float>, list<float>}|null
     */
    public function perfil(float $q5PorMil, float $e0, string $sexo = 'T'): ?array
    {
        $q5 = $q5PorMil / 1000.0;
        if (!($q5 > 0 && $q5 < 1)) {
            return null;
        }
        $k = $this->resolverK($q5, $e0, $sexo);

        return $k === null ? null : $this->modelo->tabla($q5, $k, $sexo);
    }
}
