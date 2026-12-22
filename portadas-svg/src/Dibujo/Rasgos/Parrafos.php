<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Texto\Fuentes;
use PortadasSvg\Texto\OrdenVisual;
use PortadasSvg\Texto\Texto;

/**
 * Cómo se escribe el texto de una plantilla: una línea que cabe en su ancho, un párrafo de varias líneas (con o sin
 * trazos, y de derecha a izquierda si toca) y dónde cae su primera línea base.
 *
 * Es parte de `Plantilla` (se usa desde ella) y se apoya en sus demás ayudas.
 */
trait Parrafos
{
    /** Distancia entre líneas, en múltiplos del tamaño de letra. */
    protected const INTERLINEADO = 1.35;

    /** Parte de una letra que queda sobre la línea base y parte que baja de ella, en múltiplos del tamaño de letra. */
    protected const ASCENDENTE = 0.8;

    protected const DESCENDENTE = 0.2;

    /**
     * Una línea de texto que cabe en `ancho`: baja de `tamanoMax` a `tamanoMin` y, si ni así cabe, la
     * recorta con «…». El `letter-spacing` de `$extra` cuenta en el ancho.
     *
     * @param array<string, float|int|string> $extra atributos extra, como letter-spacing o font-style
     */
    protected function rotulo(string $texto, float $x, float $y, float $ancho, float $tamanoMax, float $tamanoMin, string $anclaje, string $color, array $extra = []): string
    {
        $espaciado = (float) ($extra['letter-spacing'] ?? 0.0);
        $ajuste = Texto::unaLinea($texto, $ancho, $tamanoMax, $tamanoMin, $this->medidaDe($extra), $espaciado);

        return $this->parrafo([$ajuste['texto']], $x, $y, $ajuste['tamano'], $anclaje, $color, $extra, $ancho);
    }

    /**
     * Texto de varias líneas con la primera línea base en (x, y). Una línea vacía deja un hueco. Con `$caja` (el ancho de
     * la caja donde empieza en `x`), un párrafo de derecha a izquierda se alinea a su borde derecho.
     *
     * @param list<string> $lineas
     * @param array<string, float|int|string> $extra
     */
    protected function parrafo(array $lineas, float $x, float $y, float $tamano, string $anclaje, string $color, array $extra = [], float $caja = 0.0): string
    {
        // Un párrafo que se lee de derecha a izquierda se alinea al borde derecho de su caja, no al izquierdo.
        if ($caja > 0.0 && $anclaje === 'start' && OrdenVisual::esDerechaAIzquierda(implode(' ', $lineas))) {
            $x += $caja;
            $anclaje = 'end';
        }
        $this->usar($extra, implode('', $lineas));
        if ($this->textoATrazos) {
            return $this->trazos()->escribir($lineas, $x, $y, $tamano, $anclaje, $color, $this->familia(), self::estiloDe($extra), self::pesoDe($extra), $this->medidaDe($extra), (float) ($extra['letter-spacing'] ?? 0.0), self::INTERLINEADO);
        }

        return Svg::elemento('text', [
            'x' => $x,
            'y' => $y,
            'font-family' => Fuentes::pila($this->familia()),
            'font-size' => $tamano,
            'text-anchor' => $anclaje,
            'fill' => $color,
        ] + $extra, Svg::lineas($lineas, $x, $tamano, self::INTERLINEADO));
    }

    /**
     * Línea base de la primera línea para que un bloque de `lineas` líneas quede centrado en la zona
     * que va de `y` a `y + alto`.
     */
    protected function baseline(float $y, float $alto, int $lineas, float $tamano): float
    {
        $visible = ($lineas - 1) * $tamano * self::INTERLINEADO + $tamano;

        return $y + ($alto - $visible) / 2 + $tamano * self::ASCENDENTE;
    }
}
