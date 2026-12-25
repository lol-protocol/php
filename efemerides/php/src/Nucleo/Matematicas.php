<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/** Aritmética de ángulos y polinomios que comparten el Sol, la Luna y los planetas. */
final class Matematicas
{
    /** Un ángulo en grados llevado al intervalo [0, 360). */
    public static function normalizarGrados(float $grados): float
    {
        $resto = fmod($grados, 360.0);
        if ($resto < 0) {
            $resto += 360.0;
        }
        // Un negativo diminuto (-1e-15) suma 360 y se redondea a 360 exacto: fuera de [0, 360) y con «30°» de grado.
        return $resto >= 360.0 ? 0.0 : $resto;
    }

    /** Lo que hay que girar para ir de `$desde` a `$hasta` por el camino corto, en [-180, 180). */
    public static function giroCorto(float $desde, float $hasta): float
    {
        return self::normalizarGrados($hasta - $desde + 180) - 180;
    }

    /**
     * Evalúa un polinomio por Horner; `$coeficientes[$i]` multiplica a t elevado a i.
     *
     * @param list<float|int> $coeficientes
     */
    public static function evaluarPolinomio(array $coeficientes, float $t): float
    {
        $resultado = 0.0;
        for ($i = count($coeficientes) - 1; $i >= 0; $i--) {
            $resultado = $resultado * $t + $coeficientes[$i];
        }
        return $resultado;
    }
}
