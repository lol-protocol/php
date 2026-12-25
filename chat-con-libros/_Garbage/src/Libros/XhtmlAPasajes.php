<?php

declare(strict_types=1);

namespace ChatLibros\Libros;

/** Dos métodos de XhtmlAPasajes. */
trait RetiradoDeXhtmlAPasajes
{
    /** El documento de un XHTML (ver TextoDeXhtml::documento). */
    public static function htmlADom(string $html): \DOMDocument
    {
        return TextoDeXhtml::documento($html);
    }

    /** Un texto con los espacios en orden (ver TextoDeXhtml::limpiar). */
    public static function limpiar(string $texto): string
    {
        return TextoDeXhtml::limpiar($texto);
    }
}
