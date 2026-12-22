<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

/**
 * Los puntos de las curvas de los adornos: arcos, elipses y espirales, aproximados con segmentos.
 *
 * Es parte de `Trazos` (se usa desde ella) y usa su constante `SEGMENTOS`.
 */
trait Curvas
{
    /**
     * Puntos de un arco de circunferencia, desde `$desde` hasta `$hasta` grados (0° a la derecha, y los
     * grados crecen hacia abajo, como el eje y del SVG).
     *
     * @return list<array{float, float}>
     */
    protected static function arco(float $cx, float $cy, float $radio, float $desde, float $hasta): array
    {
        $puntos = [];
        for ($i = 0; $i <= self::SEGMENTOS; $i++) {
            $angulo = deg2rad($desde + ($hasta - $desde) * $i / self::SEGMENTOS);
            $puntos[] = [$cx + $radio * cos($angulo), $cy + $radio * sin($angulo)];
        }

        return $puntos;
    }

    /**
     * Puntos de una elipse de semiejes `$rx` y `$ry`, girada `$giro` grados.
     *
     * @return list<array{float, float}>
     */
    protected static function elipse(float $cx, float $cy, float $rx, float $ry, float $giro = 0.0): array
    {
        $puntos = [];
        $seno = sin(deg2rad($giro));
        $coseno = cos(deg2rad($giro));
        for ($i = 0; $i < self::SEGMENTOS; $i++) {
            $angulo = 2 * M_PI * $i / self::SEGMENTOS;
            $x = $rx * cos($angulo);
            $y = $ry * sin($angulo);
            $puntos[] = [$cx + $x * $coseno - $y * $seno, $cy + $x * $seno + $y * $coseno];
        }

        return $puntos;
    }

    /**
     * Espiral que parte de su borde exterior (a `$radio` del centro, en el ángulo `$inicio`) y gira
     * `$vueltas` vueltas hacia dentro, con el signo de `$sentido` (1 horario en pantalla, -1 antihorario).
     *
     * @return list<array{float, float}>
     */
    protected static function espiral(float $cx, float $cy, float $radio, float $inicio, float $vueltas, int $sentido = 1): array
    {
        $puntos = [];
        $pasos = (int) ceil(self::SEGMENTOS * $vueltas);
        for ($i = 0; $i <= $pasos; $i++) {
            $t = $i / $pasos;
            $angulo = deg2rad($inicio) + $sentido * 2 * M_PI * $vueltas * $t;
            $r = $radio * (1 - 0.85 * $t);
            $puntos[] = [$cx + $r * cos($angulo), $cy + $r * sin($angulo)];
        }

        return $puntos;
    }
}
