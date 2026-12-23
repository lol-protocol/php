<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Plantillas;

use PortadasSvg\Dibujo\EstiloDelAutor;
use PortadasSvg\Dibujo\EstiloDelSubtitulo;
use PortadasSvg\Dibujo\EstiloDelTitulo;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Libro;

/**
 * Libro tipográfico: sin marco, el autor y el título a la izquierda en serif, y el emblema de la tradición
 * en grande, de línea fina, ocupando la mitad de abajo.
 */
final class Tipografica extends Plantilla
{
    /** Barra de acento sobre el autor: distancia al borde superior del corte, ancho y alto. */
    private const BARRA_Y = 16.0;
    private const BARRA_ANCHO = 14.0;
    private const BARRA_ALTO = 1.2;
    /** Autor: distancia de su línea base al borde superior, tamaño y espaciado entre letras. */
    private const AUTOR_Y = 28.0;
    private const AUTOR_TAMANO_MAX = 4.4;
    private const AUTOR_TAMANO_MIN = 3.2;
    private const AUTOR_ESPACIADO = 1.0;
    /** Título: distancia al borde superior del corte, alto disponible (fracción del alto) y tamaño. */
    private const TITULO_Y = 36.0;
    private const TITULO_ALTO = 0.28;
    private const TITULO_TAMANO_MAX = 20.0;
    private const TITULO_TAMANO_MIN = 8.0;
    /** Subtítulo: alto disponible y tamaño. */
    private const SUBTITULO_ALTO = 16.0;
    private const SUBTITULO_TAMANO_MAX = 5.2;
    /** Traductor: distancia de su línea base al borde inferior del emblema, y tamaño. */
    /** Emblema: altura de su centro (fracción del alto), radio máximo y grosor de la línea en mm. */
    private const EMBLEMA_Y = 0.73;
    private const EMBLEMA_RADIO = 34.0;
    private const EMBLEMA_TRAZO = 0.3;
    /** Pie con la editorial: distancia de su línea base al borde inferior del corte. */
    private const PIE_ABAJO = 14.0;

    protected const COLORES = ['fondo' => '#f7f2e8', 'texto' => '#1f2a30', 'acento' => '#9a3b26'];

    /** Saturación y luminosidad de cada color de un libro con categoría; el tono lo da la categoría. */
    protected const PALETA = ['fondo' => [0.35, 0.94], 'texto' => [0.40, 0.12], 'acento' => [0.58, 0.34]];

    protected function portada(Libro $libro, Rectangulo $panel): string
    {
        $colores = $libro->colores;
        $x = $panel->x + self::MARGEN;
        $ancho = $panel->ancho - 2 * self::MARGEN;

        $svg = $this->rectangulo(new Rectangulo($x, $panel->y + self::BARRA_Y, self::BARRA_ANCHO, self::BARRA_ALTO), ['fill' => $colores['acento']]);
        $svg .= $this->rotuloDelAutor($libro, $x, $panel->y + self::AUTOR_Y, $ancho, 'start', new EstiloDelAutor(max: self::AUTOR_TAMANO_MAX, min: self::AUTOR_TAMANO_MIN, espaciado: self::AUTOR_ESPACIADO, color: $colores['acento']));

        $svg .= $this->tituloYSubtitulo(
            $libro, $x, $ancho, 'start', $panel->y + self::TITULO_Y, $panel->alto * self::TITULO_ALTO, false,
            new EstiloDelTitulo(max: self::TITULO_TAMANO_MAX, min: self::TITULO_TAMANO_MIN, color: $colores['texto']),
            new EstiloDelSubtitulo(alto: self::SUBTITULO_ALTO, max: self::SUBTITULO_TAMANO_MAX, color: $colores['texto'], estilo: ['font-style' => 'italic']),
        );

        // Abajo, el emblema de la tradición en grande y de línea fina, centrado.
        $radio = min(self::EMBLEMA_RADIO, $ancho / 2);
        $svg .= $this->adorno($libro)->emblema($panel->x + $panel->ancho / 2, $panel->y + $panel->alto * self::EMBLEMA_Y, $radio, $colores['acento'], self::EMBLEMA_TRAZO);

        $svg .= $this->rotuloDelTraductor($libro, $x, $panel->y + $panel->alto - self::PIE_ABAJO - 6.0, $ancho, 'start', ['font-style' => 'italic']);
        $svg .= $this->editorial($libro, $x, $panel->y + $panel->alto - self::PIE_ABAJO, 'start', $ancho);

        return $svg;
    }
}
