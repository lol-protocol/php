<?php

declare(strict_types=1);

namespace PortadasSvg\Salida\Avisos;

use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\MuestraDeImagen;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Salida\Avisos;

/** Los avisos de la imagen de la portada: la que la plantilla no usa, y la marca de agua sobre la que el texto no se lee. */
final class AvisosDeImagen
{
    /** Fracción de la portada que puede quedar por debajo del contraste mínimo sobre la marca de agua. */
    private const MARCA_DE_AGUA_TOLERANCIA = 0.1;

    /** @return list<string> */
    public static function imagenSinUso(Libro $libro, Plantilla $plantilla): array
    {
        if ($libro->imagen === null || $plantilla->dibujaImagen()) {
            return [];
        }

        return ["la imagen no se usa: la plantilla '{$libro->plantilla}' es solo de letra (usa 'ilustrada' para una ilustración, o una plantilla con marca de agua)."];
    }

    /**
     * Cuando la imagen es marca de agua (ver `Plantilla::dibujaImagen`), si el texto se lee sobre ella. Se mezcla cada celda
     * de una muestra de la imagen con el fondo, con la opacidad del libro, y se mide el contraste del texto con el
     * resultado. La ilustración de `ilustrada` no lleva texto encima, y un SVG no se puede muestrear.
     *
     * @return list<string>
     */
    public static function contrasteConLaMarcaDeAgua(Libro $libro, Plantilla $plantilla): array
    {
        if ($libro->imagen === null || !$plantilla->dibujaImagen() || $plantilla->imagenEsIlustracion()) {
            return [];
        }
        $muestra = MuestraDeImagen::colores($libro->imagen);
        if ($muestra === null) {
            return ['No se pudo medir el contraste del texto sobre la marca de agua (un SVG, o falta la extensión gd de PHP): revisa a ojo que el título se lea.'];
        }
        $mal = 0;
        foreach ($muestra as $color) {
            if (Color::contraste($libro->colores['texto'], Color::mezclar($libro->colores['fondo'], $color, $libro->imagenOpacidad)) < Avisos::CONTRASTE_MINIMO) {
                $mal++;
            }
        }
        if ($mal / count($muestra) <= self::MARCA_DE_AGUA_TOLERANCIA) {
            return [];
        }

        return [sprintf('El texto casi no se lee sobre la marca de agua en el %d %% de la portada (contraste menor de 4,5:1): baja la imagen_opacidad (hoy %s) o usa una imagen más clara u oscura según el fondo.', (int) round(100 * $mal / count($muestra)), Numeros::mm($libro->imagenOpacidad))];
    }
}
