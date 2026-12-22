<?php

declare(strict_types=1);

namespace PortadasSvg\Salida\Avisos;

use PortadasSvg\Dibujo\Complemento;
use PortadasSvg\Libro\Isbn;
use PortadasSvg\Libro\Issn;
use PortadasSvg\Libro\Libro;

/** Avisos de los datos de un libro: el traductor y el código de barras (ISBN, ISSN y complemento). */
final class AvisosDeDatos
{
    /** @return list<string> */
    public static function traductor(Libro $libro): array
    {
        $traductor = $libro->textos->traductor;

        return $traductor === '' ? [] : ["El traductor «{$traductor}» figura en la cubierta: una traducción moderna puede no ser de dominio público; comprueba su licencia."];
    }

    /** @return list<string> */
    public static function codigoDeBarras(Libro $libro): array
    {
        $textos = $libro->textos;
        $avisos = [];
        if ($textos->isbn !== '' && !Isbn::valido($textos->isbn)) {
            $avisos[] = "El ISBN «{$textos->isbn}» no es válido (el dígito de control no cuadra): revísalo antes de imprimirlo.";
        }
        if ($textos->issn !== '' && !Issn::valido($textos->issn)) {
            $avisos[] = "El ISSN «{$textos->issn}» no es válido (el dígito de control no cuadra): revísalo antes de imprimirlo.";
        }
        if ($textos->complemento !== '' && !Complemento::valido($textos->complemento)) {
            $avisos[] = "El complemento «{$textos->complemento}» no se dibuja: debe tener 5 dígitos (el precio) o 2 (el número de una revista).";
        }

        return $avisos;
    }
}
