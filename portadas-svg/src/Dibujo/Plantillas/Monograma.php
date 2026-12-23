<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Plantillas;

use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\EstiloDelAutor;
use PortadasSvg\Dibujo\EstiloDelSubtitulo;
use PortadasSvg\Dibujo\EstiloDelTitulo;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Libro;

/**
 * Libro con monograma: la inicial del título, enorme y casi del color del fondo, detrás del título y el autor
 * centrados, entre dos filetes de acento. Con adorno de tradición, su friso sustituye al filete de arriba.
 */
final class Monograma extends Plantilla
{
    /** La inicial: tamaño (fracción del ancho útil), línea base (fracción del alto del corte) y cuánto se mezcla el acento con el fondo. */
    private const INICIAL_TAMANO = 1.0;
    private const INICIAL_Y = 0.56;
    private const INICIAL_TENUE = 0.16;
    /** Filetes: distancia al borde del margen, ancho (fracción del ancho útil) y grosor. */
    private const FILETE_Y = 12.0;
    private const FILETE_ANCHO = 0.5;
    private const FILETE_GROSOR = 0.5;
    /** Friso del adorno de la tradición, que sustituye al filete de arriba: ancho y alto. */
    private const FRISO_ANCHO = 54.0;
    private const FRISO_ALTO = 4.0;
    /** Título: arranque (fracción del alto), alto disponible (fracción del alto) y tamaño. */
    private const TITULO_Y = 0.3;
    private const TITULO_ALTO = 0.3;
    private const TITULO_TAMANO_MAX = 15.0;
    private const TITULO_TAMANO_MIN = 8.0;
    /** Subtítulo: alto disponible y tamaño. */
    private const SUBTITULO_ALTO = 18.0;
    private const SUBTITULO_TAMANO_MAX = 5.0;
    /** Autor: distancia de su línea base al margen inferior, tamaño y espaciado entre letras. */
    private const AUTOR_ARRIBA_DEL_MARGEN = 16.0;
    private const AUTOR_TAMANO_MAX = 5.2;
    private const AUTOR_TAMANO_MIN = 3.4;
    private const AUTOR_ESPACIADO = 1.6;
    /** Traductor: separación bajo el autor y tamaño. */
    private const TRADUCTOR_SEPARACION = 7.0;

    protected const COLORES = ['fondo' => '#16213a', 'texto' => '#f1ead8', 'acento' => '#c9a24d'];

    /** Saturación y luminosidad de cada color de un libro con categoría; el tono lo da la categoría. */
    protected const PALETA = ['fondo' => [0.40, 0.16], 'texto' => [0.35, 0.92], 'acento' => [0.55, 0.60]];

    protected function portada(Libro $libro, Rectangulo $panel): string
    {
        $colores = $libro->colores;
        $x = $panel->x + self::MARGEN;
        $ancho = $panel->ancho - 2 * self::MARGEN;
        $centro = $panel->x + $panel->ancho / 2;
        $svg = '';

        // La inicial, detrás de todo lo demás.
        if (preg_match('/\p{L}|\p{N}/u', $libro->textos->titulo, $letra) === 1) {
            $inicial = Mayusculas::de($letra[0], $libro->idioma);
            $svg .= $this->parrafo([$inicial], $centro, $panel->y + $panel->alto * self::INICIAL_Y, $ancho * self::INICIAL_TAMANO, 'middle', Color::mezclar($colores['fondo'], $colores['acento'], self::INICIAL_TENUE));
        }

        // Dos filetes de acento: el de arriba lo sustituye el friso de la tradición, si la hay.
        $filete = static fn (float $y): Rectangulo => new Rectangulo($centro - $ancho * self::FILETE_ANCHO / 2, $y, $ancho * self::FILETE_ANCHO, self::FILETE_GROSOR);
        $arriba = $panel->y + self::MARGEN + self::FILETE_Y;
        $svg .= $this->frisoOAlternativa($libro, new Rectangulo($centro - self::FRISO_ANCHO / 2, $arriba - self::FRISO_ALTO / 2, self::FRISO_ANCHO, self::FRISO_ALTO), $this->rectangulo($filete($arriba), ['fill' => $colores['acento']]));
        $autorY = $panel->y + $panel->alto - self::MARGEN - self::AUTOR_ARRIBA_DEL_MARGEN;
        $svg .= $this->rectangulo($filete($autorY - 11.0), ['fill' => $colores['acento']]);

        $svg .= $this->tituloYSubtitulo(
            $libro, $centro, $ancho, 'middle', $panel->y + $panel->alto * self::TITULO_Y, $panel->alto * self::TITULO_ALTO, true,
            new EstiloDelTitulo(max: self::TITULO_TAMANO_MAX, min: self::TITULO_TAMANO_MIN, color: $colores['texto']),
            new EstiloDelSubtitulo(alto: self::SUBTITULO_ALTO, max: self::SUBTITULO_TAMANO_MAX, color: $colores['acento'], estilo: ['font-style' => 'italic']),
        );

        $svg .= $this->autorYTraductor($libro, $centro, $autorY, $ancho, 'middle', self::TRADUCTOR_SEPARACION, new EstiloDelAutor(max: self::AUTOR_TAMANO_MAX, min: self::AUTOR_TAMANO_MIN, espaciado: self::AUTOR_ESPACIADO, color: $colores['texto']));
        $svg .= $this->pieDeLaPortada($libro, $panel, $centro, 'middle', $ancho);

        return $svg;
    }
}
