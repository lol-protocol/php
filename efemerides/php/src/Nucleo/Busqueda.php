<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/** Busca el instante en que un ángulo que siempre crece llega a un valor. Port de js/nucleo/busqueda.js. */
final class Busqueda
{
    private const MAXIMO_DE_PASOS = 40;
    /** Una millonésima de grado: menos de un segundo de tiempo, incluso para el Sol. */
    private const TOLERANCIA_GRADOS = 1e-6;

    /**
     * El día juliano en que `$angulo($jd)` vale `$objetivo` grados, cerca de `$jdAproximado`. El ángulo tiene que crecer
     * siempre, a unos `$gradosPorDia`. Devuelve null si la búsqueda se sale del rango que cubren las tablas.
     *
     * @param callable(float): float $angulo
     */
    public static function instanteDelAngulo(callable $angulo, float $objetivo, float $jdAproximado, float $gradosPorDia): ?float
    {
        $jd = $jdAproximado;
        for ($i = 0; $i < self::MAXIMO_DE_PASOS; $i++) {
            if ($jd < Calendario::jdMinimo() || $jd > Calendario::jdMaximo()) {
                return null;
            }
            $falta = Matematicas::giroCorto($angulo($jd), $objetivo);
            if (abs($falta) < self::TOLERANCIA_GRADOS) {
                break;
            }
            $jd += $falta / $gradosPorDia;
        }
        return $jd;
    }
}
