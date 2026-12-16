<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/** La Luna: su longitud (los 32 términos mayores de la serie de Meeus) y su fase a partir de las longitudes del Sol y de la Luna. */
final class Luna
{
    /** Longitud eclíptica tropical de la Luna (equinoccio de la fecha) para `$t` siglos TT desde J2000. */
    public static function longitudLuna(float $t): float
    {
        $modelo = Modelo::datos();
        $radianes = Constantes::RADIANES_POR_GRADO;
        $luna = $modelo['luna'];
        $longitudMedia = Matematicas::evaluarPolinomio($luna['media'], $t);
        $elongacionMedia = Matematicas::evaluarPolinomio($luna['d'], $t) * $radianes;
        $anomaliaDelSol = Matematicas::evaluarPolinomio($luna['m'], $t) * $radianes;
        $anomaliaDeLaLuna = Matematicas::evaluarPolinomio($luna['mp'], $t) * $radianes;
        $argumentoDeLatitud = Matematicas::evaluarPolinomio($luna['f'], $t) * $radianes;
        $excentricidadDeLaTierra = Matematicas::evaluarPolinomio($luna['excentricidad'], $t);
        $suma = 0.0;
        foreach ($modelo['terminos_lunares'] as $termino) {
            $argumento = $termino[0] * $elongacionMedia + $termino[1] * $anomaliaDelSol + $termino[2] * $anomaliaDeLaLuna + $termino[3] * $argumentoDeLatitud;
            $suma += $termino[4] * ($excentricidadDeLaTierra ** abs($termino[1])) * sin($argumento);
        }
        $suma += $luna['aditivos'][0] * sin(($luna['a1'][0] + $luna['a1'][1] * $t) * $radianes)
            + $luna['aditivos'][1] * sin($longitudMedia * $radianes - $argumentoDeLatitud)
            + $luna['aditivos'][2] * sin(($luna['a2'][0] + $luna['a2'][1] * $t) * $radianes);
        return Matematicas::normalizarGrados($longitudMedia + $suma / 1e6);
    }

    /**
     * La fase de la Luna a partir de las longitudes del Sol y de la Luna.
     *
     * @return array{fase: string, elongacion: float, iluminacion: float}
     */
    public static function faseLunar(float $longitudDelSol, float $longitudDeLaLuna): array
    {
        Validacion::comprobarFinito($longitudDelSol, 'lonSol');
        Validacion::comprobarFinito($longitudDeLaLuna, 'lonLuna');
        $elongacion = Matematicas::normalizarGrados($longitudDeLaLuna - $longitudDelSol);
        return [
            'fase' => Modelo::fases()[(int) floor(Matematicas::normalizarGrados($elongacion + 22.5) / 45)],
            'elongacion' => $elongacion,
            'iluminacion' => (1 - cos($elongacion * Constantes::RADIANES_POR_GRADO)) / 2,
        ];
    }
}
