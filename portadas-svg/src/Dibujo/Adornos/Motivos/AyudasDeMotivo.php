<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Motivos;

/**
 * Las ayudas con que se dibuja un motivo: líneas, cajas, círculos, arcos, rayos, elipses y hojas en el cuadrado de -1 a 1, escalado al radio.
 *
 * Es parte de `Motivo` (se usa desde ella) y usa las ayudas de `Trazos`, su clase madre.
 */
trait AyudasDeMotivo
{
    /**
     * Línea por puntos del cuadrado de -1 a 1.
     *
     * @param list<array{float, float}> $puntos
     */
    private function lineaPor(array $puntos, bool $cerrada = false): string
    {
        return self::linea(array_map(fn (array $p): array => [$this->cx + $p[0] * $this->r, $this->cy + $p[1] * $this->r], $puntos), $this->color, $this->grosor, $cerrada);
    }

    /** Línea recta de (x1, y1) a (x2, y2). */
    private function segmentoEn(float $x1, float $y1, float $x2, float $y2): string
    {
        return $this->lineaPor([[$x1, $y1], [$x2, $y2]]);
    }

    /** Rectángulo de esquinas opuestas (x1, y1) y (x2, y2). */
    private function cajaEn(float $x1, float $y1, float $x2, float $y2): string
    {
        return $this->lineaPor([[$x1, $y1], [$x2, $y1], [$x2, $y2], [$x1, $y2]], true);
    }

    /** Raya que apunta al centro (x, y), entre dos distancias de él, en la dirección `$grados`. */
    private function rayoEn(float $x, float $y, float $desde, float $hasta, float $grados): string
    {
        return $this->lineaPor([self::puntoEn($x, $y, $desde, $grados), self::puntoEn($x, $y, $hasta, $grados)]);
    }

    /**
     * Un dibujo y su reflejo: lo que `$dibujo` pinta a la izquierda y a la derecha del eje.
     *
     * @param callable(int): string $dibujo recibe el lado: -1 a la izquierda y 1 a la derecha
     */
    private function aLosDosLados(callable $dibujo): string
    {
        return $dibujo(-1) . $dibujo(1);
    }

    private function circuloEn(float $x, float $y, float $radio, bool $lleno = false): string
    {
        return self::circulo($this->cx + $x * $this->r, $this->cy + $y * $this->r, $radio * $this->r, $this->color, $this->grosor, $lleno);
    }

    /** Arco de circunferencia (ángulos en grados, 0° a la derecha, crecen hacia abajo). */
    private function arcoEn(float $x, float $y, float $radio, float $desde, float $hasta): string
    {
        return self::linea(self::arco($this->cx + $x * $this->r, $this->cy + $y * $this->r, $radio * $this->r, $desde, $hasta), $this->color, $this->grosor);
    }

    private function elipseEn(float $x, float $y, float $rx, float $ry, float $giro = 0.0): string
    {
        return self::linea(self::elipse($this->cx + $x * $this->r, $this->cy + $y * $this->r, $rx * $this->r, $ry * $this->r, $giro), $this->color, $this->grosor, true);
    }

    private function hojaEn(float $x, float $y, float $largo, float $ancho, float $giro): string
    {
        return self::linea(self::hoja($this->cx + $x * $this->r, $this->cy + $y * $this->r, $largo * $this->r, $ancho * $this->r, $giro), $this->color, $this->grosor, true);
    }
}
