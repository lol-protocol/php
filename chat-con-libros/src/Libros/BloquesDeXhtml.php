<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

/**
 * El XHTML de un capítulo EPUB como una lista de encabezados y párrafos, en orden: recorre el DOM y decide qué es un
 * bloque. XhtmlAPasajes los convierte en capítulos y pasajes.
 */
final class BloquesDeXhtml
{
    public const ENCABEZADO = 'encabezado';
    public const PARRAFO = 'parrafo';

    /** @return list<array{0:string, 1:string}> de cada bloque, si es ENCABEZADO o PARRAFO y su texto */
    public static function leer(string $html): array
    {
        $cuerpo = TextoDeXhtml::documento($html)->getElementsByTagName('body')->item(0);
        $bloques = [];
        if ($cuerpo !== null) {
            self::recorrer($cuerpo, $bloques);
        }
        return $bloques;
    }

    /** Si el texto de un encabezado, aunque sea uno menor (h4–h6), es el de un capítulo: un número solo, o «Capítulo 4» en cualquier idioma. */
    public static function esCapitulo(string $texto): bool
    {
        return TextoPlano::esNumeroDeCapitulo($texto) || TextoPlano::abreCapituloEnCualquierIdioma($texto);
    }

    /**
     * @param list<array{0:string, 1:string}> $bloques
     */
    private static function recorrer(\DOMNode $nodo, array &$bloques): void
    {
        $enLinea = '';
        foreach ($nodo->childNodes as $hijo) {
            if ($hijo instanceof \DOMText) {
                $enLinea .= $hijo->nodeValue;
                continue;
            }
            if (!$hijo instanceof \DOMElement) {
                continue;
            }
            $etiqueta = strtolower($hijo->nodeName);
            if (TextoDeXhtml::seOmite($hijo)) {
                continue;
            }
            // Un <a> o un <span> que envuelve párrafos o encabezados no es texto en línea: se recorre.
            $tieneBloques = self::tieneBloques($hijo);
            if (!$tieneBloques && !in_array($etiqueta, TextoDeXhtml::BLOQUES, true)) {
                $enLinea .= $etiqueta === 'br' ? ' ' : TextoDeXhtml::de($hijo);
                continue;
            }
            self::vaciar($enLinea, $bloques);
            if (preg_match('/^h[1-6]$/', $etiqueta)) {
                $texto = TextoDeXhtml::limpiar(TextoDeXhtml::de($hijo));
                $bloques[] = [$etiqueta <= 'h3' || self::esCapitulo($texto) ? self::ENCABEZADO : self::PARRAFO, $texto];
            } elseif ($tieneBloques) {
                self::recorrer($hijo, $bloques);
            } elseif (!TextoDeXhtml::esLineaDeIndice($hijo)) {
                $bloques[] = [self::PARRAFO, TextoDeXhtml::limpiar(TextoDeXhtml::de($hijo))];
            }
        }
        self::vaciar($enLinea, $bloques);
    }

    /** @param list<array{0:string, 1:string}> $bloques */
    private static function vaciar(string &$enLinea, array &$bloques): void
    {
        $texto = TextoDeXhtml::limpiar($enLinea);
        if ($texto !== '') {
            $bloques[] = [self::PARRAFO, $texto];
        }
        $enLinea = '';
    }

    private static function tieneBloques(\DOMElement $nodo): bool
    {
        foreach ($nodo->getElementsByTagName('*') as $descendiente) {
            if (in_array(strtolower($descendiente->nodeName), TextoDeXhtml::BLOQUES, true)) {
                return true;
            }
        }
        return false;
    }
}
