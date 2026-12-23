<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;

/** Trazos de línea con los que se dibujan los adornos y los motivos: líneas quebradas, círculos y curvas. */
abstract class Trazos
{
    use Curvas, Siluetas;

    /** Segmentos con los que se aproxima una circunferencia o una curva: a ese tamaño no se nota la diferencia. */
    protected const SEGMENTOS = 48;

    /**
     * Línea quebrada por los puntos dados.
     *
     * @param list<array{float, float}> $puntos
     */
    protected static function linea(array $puntos, string $color, float $grosor, bool $cerrada = false): string
    {
        $lista = implode(' ', array_map(static fn (array $punto): string => Svg::n($punto[0]) . ',' . Svg::n($punto[1]), $puntos));

        return Svg::elemento($cerrada ? 'polygon' : 'polyline', [
            'points' => $lista,
            'fill' => 'none',
            'stroke' => $color,
            'stroke-width' => $grosor,
            'stroke-linejoin' => 'miter',
            'stroke-linecap' => 'square',
        ]);
    }

    /** Una línea de lado a lado de `$zona`, a la altura `$y`: el filete de un friso. */
    protected static function horizontal(Rectangulo $zona, float $y, string $color, float $grosor): string
    {
        return self::linea([[$zona->x, $y], [$zona->x + $zona->ancho, $y]], $color, $grosor);
    }

    /**
     * Lo que `$dibujo` pinta en cada una de las `$cuantos` direcciones repartidas por igual alrededor de un centro.
     *
     * @param callable(float): string $dibujo recibe los grados de su dirección (0° a la derecha, y crecen hacia abajo)
     */
    protected static function alrededor(int $cuantos, callable $dibujo): string
    {
        $svg = '';
        for ($i = 0; $i < $cuantos; $i++) {
            $svg .= $dibujo(360 * $i / $cuantos);
        }

        return $svg;
    }

    protected static function circulo(float $cx, float $cy, float $radio, string $color, float $grosor, bool $relleno = false): string
    {
        return Svg::elemento('circle', ['cx' => $cx, 'cy' => $cy, 'r' => $radio, 'fill' => $relleno ? $color : 'none'] + ($relleno ? [] : ['stroke' => $color, 'stroke-width' => $grosor]));
    }

    /**
     * El grosor de línea de un emblema de `$radio` mm (el que se pide con `$trazo`, o el que le toca por su tamaño)
     * y el radio que queda para dibujar: un trazo tiene ancho, así que, para que el dibujo no se salga de su cuadrado
     * (ni las puntas de una estrella), se le resta al radio.
     *
     * @return array{float, float} [grosor, radio útil]
     */
    protected static function trazoYRadio(float $radio, ?float $trazo): array
    {
        $grosor = self::trazoDe($radio, $trazo);

        return [$grosor, $radio - $grosor];
    }

    /** Solo el grosor, para los emblemas que restan al radio otra cosa. */
    protected static function trazoDe(float $radio, ?float $trazo): float
    {
        return $trazo ?? self::grosor($radio);
    }

    /** Grosor de línea para un adorno de `$alto` mm: fino, pero no tanto que se pierda en pantalla. */
    protected static function grosor(float $alto): float
    {
        return max(0.18, Numeros::redondear($alto * 0.045, 2));
    }
}
