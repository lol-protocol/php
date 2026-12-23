<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Plantillas;

use PortadasSvg\Dibujo\EstiloDelAutor;
use PortadasSvg\Dibujo\EstiloDelSubtitulo;
use PortadasSvg\Dibujo\EstiloDelTitulo;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;

/**
 * Libro ilustrado: la imagen del libro (`imagen`) ocupa la parte de arriba de la portada, a sangre, y debajo va una
 * franja con el título y el autor. Sin imagen, el emblema de la tradición (si la tiene) hace de ilustración.
 */
final class Ilustrada extends Plantilla
{
    use MedidasDeLaIlustrada;

    public function imagenEsIlustracion(): bool
    {
        return true;
    }

    /** La imagen es la ilustración de la portada: no se repite como marca de agua. */
    protected function marcaDeAgua(Libro $libro, Rectangulo $panel): string
    {
        return '';
    }

    protected const COLORES = ['fondo' => '#f6f1e6', 'texto' => '#1d1b17', 'acento' => '#9a3b22'];

    /** Saturación y luminosidad de cada color de un libro con categoría; el tono lo da la categoría. */
    protected const PALETA = ['fondo' => [0.40, 0.92], 'texto' => [0.30, 0.12], 'acento' => [0.55, 0.32]];

    /** Sin imagen: un fondo tenue con anillos concéntricos y, dentro, el emblema de la tradición o un punto. */
    private function ilustracionSinImagen(Libro $libro, Rectangulo $panel, Rectangulo $zona, float $alto): string
    {
        $colores = $libro->colores;
        $cx = $panel->x + $panel->ancho / 2;
        $svg = $this->rectangulo($zona, ['fill' => $colores['acento'], 'fill-opacity' => 0.12]);
        $cy = $panel->y + $alto / 2;
        $mayor = min($panel->ancho * self::ANILLO_RADIO, $alto / 2 - self::ANILLO_MARGEN);
        $anillos = '';
        foreach ([$mayor, $mayor * self::ANILLO_INTERIOR] as $radio) {
            $anillos .= Svg::elemento('circle', ['cx' => $cx, 'cy' => $cy, 'r' => $radio, 'fill' => 'none', 'stroke' => $colores['acento'], 'stroke-width' => self::ANILLO_TRAZO]);
        }
        $svg .= Svg::elemento('g', ['opacity' => self::ANILLO_OPACIDAD], $anillos);
        if ($libro->tradicion !== null) {
            $svg .= $this->adorno($libro)->emblema($cx, $cy, $mayor * self::EMBLEMA_RADIO, $colores['acento'], self::EMBLEMA_TRAZO);
        } else {
            $svg .= Svg::elemento('circle', ['cx' => $cx, 'cy' => $cy, 'r' => self::CENTRO_RADIO, 'fill' => $colores['acento']]);
        }

        return $svg;
    }

    protected function portada(Libro $libro, Rectangulo $panel): string
    {
        $colores = $libro->colores;
        $sangrado = $libro->formato->sangrado;
        $x = $panel->x + self::MARGEN;
        $ancho = $panel->ancho - 2 * self::MARGEN;
        $cx = $panel->x + $panel->ancho / 2;

        // La imagen llega al borde del papel, sangrado incluido, por arriba y por los lados que no son lomo.
        $alto = $panel->alto * self::IMAGEN_ALTO;
        $zona = new Rectangulo($panel->x, $panel->y - $sangrado, $panel->ancho + $sangrado, $alto + $sangrado);
        $svg = '';
        if ($libro->imagen !== null) {
            $svg .= $this->imagen($libro->imagen, $zona, 'xMidYMid slice');
        } else {
            $svg .= $this->ilustracionSinImagen($libro, $panel, $zona, $alto);
        }
        $svg .= $this->rectangulo(new Rectangulo($panel->x, $panel->y + $alto, $panel->ancho + $sangrado, self::FILETE_ALTO), ['fill' => $colores['acento']]);

        $abajo = $panel->y + $alto + self::FILETE_ALTO + self::TITULO_ARRIBA;
        $svg .= $this->tituloYSubtitulo(
            $libro, $cx, $ancho, 'middle', $abajo, $panel->alto * self::TITULO_ALTO, false,
            new EstiloDelTitulo(max: self::TITULO_TAMANO_MAX, min: self::TITULO_TAMANO_MIN, color: $colores['texto']),
            new EstiloDelSubtitulo(alto: self::SUBTITULO_ALTO, max: self::SUBTITULO_TAMANO_MAX, color: $colores['texto'], estilo: ['font-style' => 'italic']),
        );
        $svg .= $this->rotuloDelAutor($libro, $cx, $panel->y + $panel->alto - self::AUTOR_ARRIBA_DEL_MARGEN - self::MARGEN / 2, $ancho, 'middle', new EstiloDelAutor(max: self::AUTOR_TAMANO_MAX, min: self::AUTOR_TAMANO_MIN, espaciado: self::AUTOR_ESPACIADO, color: $colores['acento']));

        return $svg;
    }
}
