<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Complemento;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Isbn;
use PortadasSvg\Libro\Issn;
use PortadasSvg\Libro\Libro;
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
            ...self::traductor($libro),
            ...self::codigoDeBarras($libro),
            ...self::lomoEstrecho($libro),
            ...self::contrasteConElFondo($libro),
            ...AvisosDeTexto::textosRecortados($libro),
        ];
    }

    /** @return list<string> */
    private static function traductor(Libro $libro): array
    {
        $traductor = $libro->textos->traductor;

        return $traductor === '' ? [] : ["El traductor «{$traductor}» figura en la cubierta: una traducción moderna puede no ser de dominio público; comprueba su licencia."];
    }

    /** @return list<string> */
    private static function codigoDeBarras(Libro $libro): array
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

    /** @return list<string> */
    private static function lomoEstrecho(Libro $libro): array
    {
        if ($libro->formato->lomo >= Plantilla::LOMO_MINIMO) {
            return [];
        }

        return ['El lomo mide ' . Numeros::mm($libro->formato->lomo) . ' mm y con menos de ' . Numeros::mm(Plantilla::LOMO_MINIMO) . ' mm no se escribe su texto: da más páginas, un papel más grueso o un `lomo_mm` propio.'];
    }

    /**
     * El color del texto contra el fondo y contra cada color del degradado. Avisa una sola vez, con el primer fondo que
     * no llega al contraste mínimo.
     *
     * @return list<string>
     */
    private static function contrasteConElFondo(Libro $libro): array
    {
        $texto = $libro->colores['texto'];
        foreach ([$libro->colores['fondo'], ...($libro->degradado === null ? [] : $libro->degradado->colores)] as $fondo) {
            $contraste = Color::contraste($texto, $fondo);
            if ($contraste < self::CONTRASTE_MINIMO) {
                return ["El texto ($texto) casi no se lee sobre el fondo $fondo (contraste " . number_format($contraste, 1, ',', '') . ':1, mínimo 4,5:1).'];
            }
        }

        return [];
    }

}
