<?php

declare(strict_types=1);

namespace MortalidadHistorica;

use InvalidArgumentException;

require_once __DIR__ . '/Modelo.php';

/**
 * Lee una tabla de vida ya armada por el modelo: supervivencia a una edad y su inversa (modelo_lectura.py).
 */
final class Lectura
{
    public const EDAD_MAXIMA = 110;

    /**
     * Proporción de los recién nacidos que llega con vida a `$edad` (0 a 110), por interpolación lineal entre los grupos
     * de edad del modelo.
     *
     * @param list<float> $l
     */
    public static function supervivenciaEn(array $l, float $edad): float
    {
        if (!($edad >= 0 && $edad <= self::EDAD_MAXIMA)) {
            throw new InvalidArgumentException('edad fuera de 0 a ' . self::EDAD_MAXIMA . ": $edad");
        }
        for ($i = 0; $i < count(Modelo::EDADES) - 1; $i++) {
            if ($edad <= Modelo::EDADES[$i + 1]) {
                $fraccion = ($edad - Modelo::EDADES[$i]) / (Modelo::EDADES[$i + 1] - Modelo::EDADES[$i]);

                return $l[$i] + $fraccion * ($l[$i + 1] - $l[$i]);
            }
        }

        return $l[count($l) - 1];
    }

    /**
     * La edad a la que la proporción de sobrevivientes baja a `$objetivo` (0 < objetivo <= 1); 110 si el modelo no llega
     * tan abajo.
     *
     * @param list<float> $l
     */
    public static function edadDeSupervivencia(array $l, float $objetivo): float
    {
        if (!($objetivo > 0 && $objetivo <= 1)) {
            throw new InvalidArgumentException("proporción fuera de (0, 1]: $objetivo");
        }
        for ($i = 0; $i < count(Modelo::EDADES) - 1; $i++) {
            if ($l[$i + 1] <= $objetivo && $objetivo <= $l[$i]) {
                if ($l[$i] === $l[$i + 1]) {
                    return (float) Modelo::EDADES[$i];
                }

                return Modelo::EDADES[$i] + ($l[$i] - $objetivo) / ($l[$i] - $l[$i + 1]) * (Modelo::EDADES[$i + 1] - Modelo::EDADES[$i]);
            }
        }

        return (float) self::EDAD_MAXIMA;
    }
}
