<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;

/** Con lo que se traza un adorno o un motivo: un color y un grosor de línea, los mismos en todo el dibujo. */
final class Pluma
{
    public function __construct(public readonly string $color, public readonly float $grosor)
    {
    }

    /** La pluma que le toca a un dibujo de `$alto` mm: fina, pero no tanto que se pierda en pantalla. */
    public static function paraAlto(string $color, float $alto): self
    {
        return new self($color, max(0.18, Numeros::redondear($alto * 0.045, 2)));
    }

    /**
     * El radio que queda para dibujar dentro de `$radio`: un trazo tiene ancho, así que, para que el dibujo no se salga
     * de su cuadrado (ni las puntas de una estrella), se le resta al radio.
     */
    public function dentro(float $radio): float
    {
        return $radio - $this->grosor;
    }

    /**
     * Línea quebrada, abierta, por los puntos dados.
     *
     * @param list<array{float, float}> $puntos
     */
    public function linea(array $puntos): string
    {
        return $this->trazo('polyline', $puntos);
    }

    /**
     * Línea quebrada que vuelve al primer punto.
     *
     * @param list<array{float, float}> $puntos
     */
    public function cerrada(array $puntos): string
    {
        return $this->trazo('polygon', $puntos);
    }

    /** Una línea de lado a lado de `$zona`, a la altura `$y`: el filete de un friso. */
    public function horizontal(Rectangulo $zona, float $y): string
    {
        return $this->linea([[$zona->x, $y], [$zona->x + $zona->ancho, $y]]);
    }

    public function circulo(float $cx, float $cy, float $radio): string
    {
        return Svg::elemento('circle', ['cx' => $cx, 'cy' => $cy, 'r' => $radio, 'fill' => 'none', 'stroke' => $this->color, 'stroke-width' => $this->grosor]);
    }

    /** Un círculo lleno, sin borde. */
    public function disco(float $cx, float $cy, float $radio): string
    {
        return Svg::elemento('circle', ['cx' => $cx, 'cy' => $cy, 'r' => $radio, 'fill' => $this->color]);
    }

    /** @param list<array{float, float}> $puntos */
    private function trazo(string $etiqueta, array $puntos): string
    {
        return Svg::elemento($etiqueta, [
            'points' => implode(' ', array_map(static fn (array $punto): string => Svg::n($punto[0]) . ',' . Svg::n($punto[1]), $puntos)),
            'fill' => 'none',
            'stroke' => $this->color,
            'stroke-width' => $this->grosor,
            'stroke-linejoin' => 'miter',
            'stroke-linecap' => 'square',
        ]);
    }
}
