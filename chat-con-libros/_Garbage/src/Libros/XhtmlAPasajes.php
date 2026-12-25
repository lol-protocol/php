<?php
// Quitado de src/Libros/XhtmlAPasajes.php (clase XhtmlAPasajes). No se carga.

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
