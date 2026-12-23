<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Plantillas;

use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\EstiloDelAutor;
use PortadasSvg\Dibujo\EstiloDelSubtitulo;
use PortadasSvg\Dibujo\EstiloDelTitulo;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;

/**
 * Libro geométrico: arriba, un círculo y un cuadrado de acento (uno lleno y otro tenue) y un cuarto de círculo que se
 * cruzan sin tocar el texto; abajo, a la izquierda, el título en negrita y el autor. Solo formas y letra: no dibuja
 * adornos de tradición.
 */
final class Geometrica extends Plantilla
{
    /** Zona de las formas: alto que ocupa (fracción del alto del corte) desde el margen superior. */
    private const FORMAS_ALTO = 0.5;
    /** Círculo: radio y posición de su centro, como fracción del ancho útil. */
    private const CIRCULO_RADIO = 0.3;
    private const CIRCULO_X = 0.64;
    private const CIRCULO_Y = 0.36;
    /** Cuadrado tenue: lado y posición de su esquina superior izquierda, como fracción del ancho útil. */
    private const CUADRADO_LADO = 0.4;
    private const CUADRADO_X = 0.0;
    private const CUADRADO_Y = 0.46;
    /** Cuarto de círculo del texto, a la derecha del cuadrado: radio (fracción del ancho útil) y qué tanto se mezcla el acento con el fondo. */
    private const CUARTO_RADIO = 0.26;
    private const TENUE = 0.32;
    /** Título: arranque (fracción del alto), alto disponible (fracción del alto) y tamaño. */
    private const TITULO_Y = 0.6;
    private const TITULO_ALTO = 0.20;
    private const TITULO_TAMANO_MAX = 15.0;
    private const TITULO_TAMANO_MIN = 8.0;
    /** Subtítulo: alto disponible y tamaño. */
    private const SUBTITULO_ALTO = 16.0;
    private const SUBTITULO_TAMANO_MAX = 4.8;
    /** Autor: distancia de su línea base al margen inferior, tamaño y espaciado entre letras. */
    private const AUTOR_ARRIBA_DEL_MARGEN = 10.0;
    private const AUTOR_TAMANO_MAX = 5.0;
    private const AUTOR_TAMANO_MIN = 3.4;
    private const AUTOR_ESPACIADO = 1.4;
    /** Traductor: separación bajo el autor y tamaño. */
    private const TRADUCTOR_SEPARACION = 6.5;

    protected const COLORES = ['fondo' => '#f1eee8', 'texto' => '#1d2227', 'acento' => '#c8452a'];

    /** Saturación y luminosidad de cada color de un libro con categoría; el tono lo da la categoría. */
    protected const PALETA = ['fondo' => [0.30, 0.93], 'texto' => [0.25, 0.12], 'acento' => [0.60, 0.35]];

    public function familia(): string
    {
        return 'sans';
    }

    protected function portada(Libro $libro, Rectangulo $panel): string
    {
        $colores = $libro->colores;
        $x = $panel->x + self::MARGEN;
        $ancho = $panel->ancho - 2 * self::MARGEN;
        $arriba = $panel->y + self::MARGEN;
        $tenue = Color::mezclar($colores['fondo'], $colores['acento'], self::TENUE);

        // Las formas: el cuadrado tenue, el cuarto de círculo y, encima, el círculo de acento.
        $svg = $this->rectangulo(new Rectangulo($x + self::CUADRADO_X * $ancho, $arriba + self::CUADRADO_Y * $ancho, self::CUADRADO_LADO * $ancho, self::CUADRADO_LADO * $ancho), ['fill' => $tenue]);
        $radio = self::CUARTO_RADIO * $ancho;
        $borde = $panel->x + $panel->ancho - self::MARGEN;
        $fondoDeFormas = $arriba + $panel->alto * self::FORMAS_ALTO;
        $svg .= Svg::elemento('path', ['d' => 'M' . Svg::n($borde) . ' ' . Svg::n($fondoDeFormas) . 'v' . Svg::n(-$radio) . 'a' . Svg::n($radio) . ' ' . Svg::n($radio) . ' 0 0 0 ' . Svg::n(-$radio) . ' ' . Svg::n($radio) . 'z', 'fill' => $colores['texto']]);
        $svg .= Svg::elemento('circle', ['cx' => $x + self::CIRCULO_X * $ancho, 'cy' => $arriba + self::CIRCULO_Y * $ancho, 'r' => self::CIRCULO_RADIO * $ancho, 'fill' => $colores['acento']]);

        $autorY = $panel->y + $panel->alto - self::MARGEN - self::AUTOR_ARRIBA_DEL_MARGEN;
        $tituloY = $panel->y + $panel->alto * self::TITULO_Y;
        // El título cabe en su fracción del alto y, en formatos bajos, en lo que queda entre él y el autor, con el subtítulo.
        $tituloAlto = min($panel->alto * self::TITULO_ALTO, $autorY - self::AUTOR_TAMANO_MAX * self::ASCENDENTE - self::SUBTITULO_ALTO - $tituloY);
        $svg .= $this->tituloYSubtitulo(
            $libro, $x, $ancho, 'start', $tituloY, $tituloAlto, false,
            new EstiloDelTitulo(max: self::TITULO_TAMANO_MAX, min: self::TITULO_TAMANO_MIN, color: $colores['texto'], estilo: ['font-weight' => 'bold']),
            new EstiloDelSubtitulo(alto: self::SUBTITULO_ALTO, max: self::SUBTITULO_TAMANO_MAX, color: $colores['acento']),
        );

        $svg .= $this->autorYTraductor($libro, $x, $autorY, $ancho, 'start', self::TRADUCTOR_SEPARACION, new EstiloDelAutor(max: self::AUTOR_TAMANO_MAX, min: self::AUTOR_TAMANO_MIN, espaciado: self::AUTOR_ESPACIADO, color: $colores['texto']));
        $svg .= $this->pieDeLaPortada($libro, $panel, $x, 'start', $ancho);

        return $svg;
    }
}
