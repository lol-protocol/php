<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

/**
 * Los puntos de las siluetas cerradas de los adornos: hojas y polígonos regulares.
 *
 * Es parte de `Trazos` (se usa desde ella) y usa su constante `SEGMENTOS`.
 */
trait Siluetas
{
    /**
     * Hoja o pétalo: una forma alargada con las dos puntas afiladas, de `$largo` por `$ancho`, con su
     * centro en (cx, cy) y girada `$giro` grados (0° apunta a la derecha).
     *
     * @return list<array{float, float}>
     */
    protected static function hoja(float $cx, float $cy, float $largo, float $ancho, float $giro = 0.0): array
    {
        $puntos = [];
        $seno = sin(deg2rad($giro));
        $coseno = cos(deg2rad($giro));
        $pasos = self::SEGMENTOS / 2;
        for ($i = 0; $i < 2 * $pasos; $i++) {
            // Primero la curva de ida por un lado y luego la de vuelta por el otro.
            $t = $i < $pasos ? $i / $pasos : ($i - $pasos) / $pasos;
            $x = ($t - 0.5) * $largo;
            $y = ($i < $pasos ? 1 : -1) * $ancho / 2 * sin(M_PI * $t);
            $puntos[] = [$cx + $x * $coseno - $y * $seno, $cy + $x * $seno + $y * $coseno];
        }

        return $puntos;
    }

    /**
     * Vértices de un polígono regular con `$lados` lados.
     *
     * @return list<array{float, float}>
     */
    protected static function poligono(float $cx, float $cy, float $radio, int $lados, float $giro = 0.0): array
    {
        $puntos = [];
        for ($i = 0; $i < $lados; $i++) {
            $angulo = deg2rad($giro + 360 * $i / $lados);
            $puntos[] = [$cx + $radio * cos($angulo), $cy + $radio * sin($angulo)];
        }

        return $puntos;
    }
}
