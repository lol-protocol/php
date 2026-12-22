<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Salida\Avisos\AvisosDeDatos;
use PortadasSvg\Salida\Avisos\AvisosDeDiseno;
use PortadasSvg\Salida\Avisos\AvisosDeImagen;
use PortadasSvg\Salida\Avisos\AvisosDeTexto;

/**
 * Cosas que conviene mirar de un libro antes de publicarlo: letras que las fuentes no tienen, el derecho de autor de una
 * traducción, un ISBN que no cuadra, un lomo muy estrecho, texto que no se lee sobre el fondo o sobre la marca de agua,
 * y textos que no caben. Un aviso no detiene nada: el libro se escribe igual.
 */
final class Avisos
{
    /** Contraste mínimo del texto con su fondo (WCAG AA para texto normal). */
    public const CONTRASTE_MINIMO = 4.5;

    /**
     * @return list<string> un aviso por cada cosa que mirar, en el orden en que se leen mejor
     */
    public static function de(Libro $libro, bool $textoATrazos = false): array
    {
        $plantilla = Plantilla::crear($libro->plantilla);

        return [
            ...AvisosDeImagen::imagenSinUso($libro, $plantilla),
            ...AvisosDeImagen::contrasteConLaMarcaDeAgua($libro, $plantilla),
            ...AvisosDeTexto::letrasSinContorno($libro, $plantilla, $textoATrazos),
            ...AvisosDeDatos::traductor($libro),
            ...AvisosDeDatos::codigoDeBarras($libro),
            ...AvisosDeDiseno::lomoEstrecho($libro),
            ...AvisosDeDiseno::contrasteConElFondo($libro),
            ...AvisosDeTexto::textosRecortados($libro),
        ];
    }
}
