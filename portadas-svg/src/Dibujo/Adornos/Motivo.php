<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

use PortadasSvg\Dibujo\Adornos\Motivos\MotivosDeTexto;
use PortadasSvg\Dibujo\Adornos\Motivos\MotivosLiterarios;

/**
 * Un dibujo pequeño por categoría de Marcalibros (ver datos/catalogos/categorias.json), de líneas finas en el color de
 * acento: una lira para la poesía, una balanza para las leyes, un faro para el modernismo anglosajón. Va en
 * la contratapa. Cada dibujo cabe en un cuadrado de `2 × radio` mm de lado centrado en el punto dado.
 *
 * Los dibujos se piensan en un cuadrado de -1 a 1 (con el eje y hacia abajo) y se escalan al radio.
 */
final class Motivo extends Trazos
{
    use MotivosDeTexto;
    use MotivosLiterarios;

    /** Categorías que tienen dibujo: las 27 de datos/catalogos/categorias.json. */
    public const CATEGORIAS = [
        'romanticismo', 'realismo', 'naturalismo', 'modernismo', 'modernismo-anglosajon', 'vanguardias', 'gotico',
        'barroco', 'clasicismo', 'simbolismo', 'realismo-magico', 'manuales', 'libros-sagrados', 'leyes', 'cartas',
        'diarios', 'ciencia', 'cocina', 'filosofia', 'teatro', 'viajes', 'cuentos', 'poesia', 'historia',
        'periodismo', 'diccionarios', 'discursos',
    ];

    private readonly float $grosor;
    private readonly float $r;

    private function __construct(private readonly float $cx, private readonly float $cy, float $radio, private readonly string $color)
    {
        $this->grosor = self::grosor($radio);
        $this->r = $radio - $this->grosor;
    }

    /** El dibujo de la categoría, o '' si no tiene. */
    public static function dibujar(string $categoria, float $cx, float $cy, float $radio, string $color): string
    {
        $motivo = new self($cx, $cy, $radio, $color);

        return match ($categoria) {
            'romanticismo' => $motivo->amanecer(),
            'realismo' => $motivo->ciudad(),
            'naturalismo' => $motivo->trigo(),
            'modernismo' => $motivo->ondas(),
            'modernismo-anglosajon' => $motivo->faro(),
            'vanguardias' => $motivo->formas(),
            'gotico' => $motivo->ojiva(),
            'barroco' => $motivo->voluta(),
            'clasicismo' => $motivo->columna(),
            'simbolismo' => $motivo->luna(),
            'realismo-magico' => $motivo->mariposa(),
            'manuales' => $motivo->engranaje(),
            'libros-sagrados' => $motivo->vela(),
            'leyes' => $motivo->balanza(),
            'cartas' => $motivo->sobre(),
            'diarios' => $motivo->calendario(),
            'ciencia' => $motivo->atomo(),
            'cocina' => $motivo->olla(),
            'filosofia' => $motivo->esfera(),
            'teatro' => $motivo->mascara(),
            'viajes' => $motivo->brujula(),
            'cuentos' => $motivo->castillo(),
            'poesia' => $motivo->lira(),
            'historia' => $motivo->reloj(),
            'periodismo' => $motivo->periodico(),
            'diccionarios' => $motivo->lupa(),
            'discursos' => $motivo->megafono(),
            default => '',
        };
    }

    /**
     * Línea por puntos del cuadrado de -1 a 1.
     *
     * @param list<array{float, float}> $puntos
     */
    private function lineaPor(array $puntos, bool $cerrada = false): string
    {
        return self::linea(array_map(fn (array $p): array => [$this->cx + $p[0] * $this->r, $this->cy + $p[1] * $this->r], $puntos), $this->color, $this->grosor, $cerrada);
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
