<?php

declare(strict_types=1);

namespace MortalidadHistorica;

use InvalidArgumentException;

require_once __DIR__ . '/Coeficientes.php';

/**
 * Port a PHP de modelo.py: el modelo log-cuadrático de mortalidad de Wilmoth et al. (2012), que arma una tabla de vida
 * completa desde la mortalidad de 0 a 5 años y la esperanza de vida al nacer, con los coeficientes de
 * datos/modelo_logcuadratico.csv (CC BY-SA 3.0 IGO, de DemoTools). Es un modelo, no una medición: ver modelo.py.
 *
 * Hace los mismos cálculos que Python, paso por paso; lo comprueban pruebas/ejecutar.php con datos/vectores.json.
 * Ajustarlo a una e0 y una 5q0 está en Ajuste.php (como modelo_ajuste.py) y leer una tabla armada, en Lectura.php.
 */
final class Modelo
{
    /** Grupos de edad del modelo: 0, 1-4, 5-9 … 105-109, 110+. */
    public const EDADES = [0, 1, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55, 60, 65, 70, 75, 80, 85, 90, 95, 100, 105, 110];

    /**
     * El orden de los sexos en modelo_logcuadratico.csv.
     *
     * @deprecated desde 2026-12-23: ya no valida nada (Coeficientes usa Esperanza::comprobarSexo); se conserva como referencia.
     */
    public const SEXOS = ['T', 'F', 'M'];

    private const AMPLITUD = [1, 4, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5];

    private Coeficientes $coeficientes;

    public function __construct(string $carpetaDeDatos)
    {
        $this->coeficientes = new Coeficientes($carpetaDeDatos);
    }

    /**
     * Tabla de vida del modelo para una mortalidad 5q0 (0 < q5 < 1) y un k: [l, e], la proporción de sobrevivientes y la
     * esperanza restante en cada grupo de edad (l(0) = 1).
     *
     * @return array{list<float>, list<float>}
     */
    public function tabla(float $q5, float $k, string $sexo = 'T'): array
    {
        if (!($q5 > 0 && $q5 < 1)) {
            throw new InvalidArgumentException("5q0 fuera de rango: $q5");
        }
        [$ax, $bx, $cx, $vx] = $this->coeficientes->de($sexo);
        $h = log($q5);
        $m = [];
        foreach ($ax as $i => $a) {
            $m[] = exp($a + $bx[$i] * $h + $cx[$i] * $h * $h + $vx[$i] * $k);
        }
        $n = count(self::EDADES);
        $a0 = $m[0] >= 0.107 ? 0.35 : 0.0425 + 2.875 * $m[0];
        $q0 = $m[0] / (1 + (1 - $a0) * $m[0]);
        $q = [$q0, 1 - (1 - $q5) / (1 - $q0)];
        for ($i = 2; $i < $n - 1; $i++) {
            $q[] = min(1.0, 5 * $m[$i] / (1 + 2.5 * $m[$i]));
        }
        $q[] = 1.0;
        $a = [$a0, 1.5];
        for ($i = 2; $i < $n - 1; $i++) {
            $a[] = 2.5;
        }
        $a[] = 1 / $m[$n - 1];
        $l = [1.0];
        for ($i = 0; $i < $n - 1; $i++) {
            $l[] = $l[$i] * (1 - $q[$i]);
        }
        $personasAnio = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $personasAnio[] = self::AMPLITUD[$i] * $l[$i + 1] + $a[$i] * $l[$i] * $q[$i];
        }
        $personasAnio[] = $l[$n - 1] / $m[$n - 1];
        $e = array_fill(0, $n, 0.0);
        $acumulado = 0.0;
        for ($i = $n - 1; $i >= 0; $i--) {
            $acumulado += $personasAnio[$i];
            $e[$i] = $l[$i] > 0 ? $acumulado / $l[$i] : 0.0;
        }

        return [$l, $e];
    }
}
