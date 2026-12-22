<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

use PortadasSvg\Dibujo\Adornos\Motivos\AyudasDeMotivo;
use PortadasSvg\Dibujo\Adornos\Motivos\MotivosCelestes;
use PortadasSvg\Dibujo\Adornos\Motivos\MotivosDeEscuelas;
use PortadasSvg\Dibujo\Adornos\Motivos\MotivosDeEstilos;
use PortadasSvg\Dibujo\Adornos\Motivos\MotivosDeOficios;
use PortadasSvg\Dibujo\Adornos\Motivos\MotivosDePapel;

/**
 * Un dibujo pequeño por categoría de Marcalibros (ver datos/catalogos/categorias.json), de líneas finas en el color de
 * acento: una lira para la poesía, una balanza para las leyes, un faro para el modernismo anglosajón. Va en
 * la contratapa. Cada dibujo cabe en un cuadrado de `2 × radio` mm de lado centrado en el punto dado.
 *
 * Los dibujos se piensan en un cuadrado de -1 a 1 (con el eje y hacia abajo) y se escalan al radio.
 */
final class Motivo extends Trazos
{
    use AyudasDeMotivo, MotivosCelestes, MotivosDeEscuelas, MotivosDeEstilos, MotivosDeOficios, MotivosDePapel;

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
}
