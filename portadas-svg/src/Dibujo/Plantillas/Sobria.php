<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Plantillas;

use PortadasSvg\Dibujo\Adornos\Motivo;
use PortadasSvg\Dibujo\EstiloDelAutor;
use PortadasSvg\Dibujo\EstiloDelSubtitulo;
use PortadasSvg\Dibujo\EstiloDelTitulo;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Libro;

/** Libro sobrio: fondo oscuro, sans, título a la izquierda y lomo en el color de acento. */
final class Sobria extends Plantilla
{
    /** Barra de acento sobre el título: distancia al borde superior del corte, ancho y alto. */
    private const BARRA_Y = 14.0;
    private const BARRA_ANCHO = 18.0;
    private const BARRA_ALTO = 2.4;
    /** Friso del adorno de la tradición, que sustituye a la barra: ancho y alto. */
    private const FRISO_ANCHO = 54.0;
    private const FRISO_ALTO = 4.0;
    /** Motivo de la categoría, arriba a la derecha: radio y distancia de su centro al borde superior del corte. */
    private const MOTIVO_RADIO = 7.0;
    private const MOTIVO_Y = 16.5;
    /** Título: distancia al borde superior del corte, alto disponible (fracción del alto) y tamaño. */
    private const TITULO_Y = 30.0;
    private const TITULO_ALTO = 0.42;
    private const TITULO_TAMANO_MAX = 16.0;
    private const TITULO_TAMANO_MIN = 8.0;
    /** Subtítulo: alto disponible y tamaño. */
    private const SUBTITULO_ALTO = 20.0;
    private const SUBTITULO_TAMANO_MAX = 5.0;
    /** Autor: distancia de su línea base al margen inferior, tamaño y espaciado entre letras. */
    private const AUTOR_ARRIBA_DEL_MARGEN = 12.0;
    private const AUTOR_TAMANO_MAX = 5.2;
    private const AUTOR_TAMANO_MIN = 3.4;
    private const AUTOR_ESPACIADO = 1.2;
    /** Regla de acento sobre el autor: separación, ancho y alto. */
    private const REGLA_SEPARACION = 9.0;
    private const REGLA_ANCHO = 12.0;
    private const REGLA_ALTO = 0.8;
    /** Traductor: separación bajo el autor y tamaño. */
    private const TRADUCTOR_SEPARACION = 7.0;

    protected const COLORES = ['fondo' => '#1c1f24', 'texto' => '#f2efe6', 'acento' => '#c8a24a'];

    /** Saturación y luminosidad de cada color de un libro con categoría; el tono lo da la categoría. */
    protected const PALETA = ['fondo' => [0.25, 0.12], 'texto' => [0.30, 0.94], 'acento' => [0.55, 0.62]];

    public function familia(): string
    {
        return 'sans';
    }

    protected function coloresLomo(Libro $libro): array
    {
        return ['fondo' => $libro->colores['acento'], 'texto' => $libro->colores['fondo']];
    }

    protected function portada(Libro $libro, Rectangulo $panel): string
    {
        $colores = $libro->colores;
        $x = $panel->x + self::MARGEN;
        $ancho = $panel->ancho - 2 * self::MARGEN;

        // Arriba, el friso de la tradición; si no tiene, una barra de acento.
        $svg = $this->frisoOAlternativa($libro, new Rectangulo($x, $panel->y + self::BARRA_Y, self::FRISO_ANCHO, self::FRISO_ALTO), $this->rectangulo(new Rectangulo($x, $panel->y + self::BARRA_Y, self::BARRA_ANCHO, self::BARRA_ALTO), ['fill' => $colores['acento']]));

        if ($libro->categoria !== null) {
            $svg .= Motivo::dibujar($libro->categoria, $panel->x + $panel->ancho - self::MARGEN - self::MOTIVO_RADIO, $panel->y + self::MOTIVO_Y, self::MOTIVO_RADIO, $colores['acento']);
        }

        $svg .= $this->tituloYSubtitulo(
            $libro, $x, $ancho, 'start', $panel->y + self::TITULO_Y, $panel->alto * self::TITULO_ALTO, false,
            new EstiloDelTitulo(max: self::TITULO_TAMANO_MAX, min: self::TITULO_TAMANO_MIN, color: $colores['texto'], estilo: ['font-weight' => 'bold']),
            new EstiloDelSubtitulo(alto: self::SUBTITULO_ALTO, max: self::SUBTITULO_TAMANO_MAX, color: $colores['acento']),
        );

        // Abajo: una regla de acento, el autor en mayúsculas espaciadas, el traductor y la editorial.
        $autorY = $panel->y + $panel->alto - self::MARGEN - self::AUTOR_ARRIBA_DEL_MARGEN;
        $svg .= $this->rectangulo(new Rectangulo($x, $autorY - self::REGLA_SEPARACION, self::REGLA_ANCHO, self::REGLA_ALTO), ['fill' => $colores['acento']]);
        $svg .= $this->autorYTraductor($libro, $x, $autorY, $ancho, 'start', self::TRADUCTOR_SEPARACION, new EstiloDelAutor(max: self::AUTOR_TAMANO_MAX, min: self::AUTOR_TAMANO_MIN, espaciado: self::AUTOR_ESPACIADO, color: $colores['texto']));
        $svg .= $this->pieDeLaPortada($libro, $panel, $x, 'start', $ancho);

        return $svg;
    }
}
