<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

use InvalidArgumentException;

/**
 * Los ángulos entre dos cuerpos vistos desde la Tierra, medidos sobre la eclíptica (la diferencia de longitudes). Es geometría: no
 * se les atribuye ningún significado. Port de js/nucleo/angulos.js.
 */
final class Angulos
{
    /** Los ángulos que se buscan, con sus nombres de siempre. */
    private const ANGULOS = ['conjuncion' => 0, 'sextil' => 60, 'cuadratura' => 90, 'trigono' => 120, 'oposicion' => 180];
    /** Con menos de 15°, una pareja cumple como mucho un ángulo (los más próximos entre sí distan 30°). */
    private const TOLERANCIA_MAXIMA = 14;

    /**
     * Las parejas de cuerpos que están a menos de `$tolerancia` grados de uno de esos ángulos, en el orden de cuerpos().
     *
     * @param array<string, float> $longitudes lo que devuelve longitudes()
     * @return list<array{astros: array{string, string}, angulo: string, separacion: float, diferencia: float}>
     */
    public static function angulosEntreAstros(array $longitudes, float $tolerancia = 5.0): array
    {
        if (!is_finite($tolerancia) || $tolerancia < 0 || $tolerancia > self::TOLERANCIA_MAXIMA) {
            throw new InvalidArgumentException('tolerancia debe estar entre 0 y ' . self::TOLERANCIA_MAXIMA . ' grados');
        }
        $cuerpos = Modelo::cuerpos();
        foreach ($cuerpos as $cuerpo) {
            Validacion::comprobarFinito($longitudes[$cuerpo] ?? NAN, "la longitud de $cuerpo");
        }
        $encontrados = [];
        foreach ($cuerpos as $i => $a) {
            foreach (array_slice($cuerpos, $i + 1) as $b) {
                $separacion = abs(Matematicas::giroCorto($longitudes[$a], $longitudes[$b]));
                foreach (self::ANGULOS as $id => $grados) {
                    $diferencia = abs($separacion - $grados);
                    if ($diferencia <= $tolerancia) {
                        $encontrados[] = ['astros' => [$a, $b], 'angulo' => $id, 'separacion' => $separacion, 'diferencia' => $diferencia];
                    }
                }
            }
        }
        return $encontrados;
    }
}
