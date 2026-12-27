<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;

/**
 * El texto de un XHTML de un EPUB como lo lee una persona: en qué codificación está, qué elementos no se leen (scripts, notas,
 * números de página, licencia) y dónde van los espacios. Qué es capítulo y qué es párrafo lo decide XhtmlAPasajes.
 */
final class TextoDeXhtml
{
    /** Los elementos que empiezan en su propia línea. */
    public const BLOQUES = [
        'p', 'div', 'section', 'article', 'body', 'blockquote', 'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'pre', 'figure', 'figcaption',
        'header', 'footer', 'aside', 'main', 'center', 'address', 'details', 'summary', 'form', 'fieldset', 'hgroup', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr',
    ];

    /** Lo que no es texto del libro; rt y rp son la lectura que va encima de un ideograma (漢字 con «かんじ»), que partiría la palabra. */
    private const OMITIR = ['script', 'style', 'head', 'nav', 'svg', 'math', 'noscript', 'template', 'rt', 'rp'];

    /** La clase con que Project Gutenberg marca su encabezado y su licencia, que no son texto del libro. */
    private const LICENCIA = 'pg-boilerplate';

    /** Marcas que van en medio del texto y no se leen: la llamada de una nota y el número de página del libro impreso. */
    private const MARCAS = ['noteref', 'pagebreak', 'doc-noteref', 'doc-pagebreak'];

    /** Un XHTML como DOM. El XHTML real trae entidades de HTML (&nbsp;, &aacute;) que el analizador de XML no conoce. */
    public static function documento(string $html): \DOMDocument
    {
        $doc = new \DOMDocument();
        // Ya es UTF-8: si un <meta> dice otra cosa, libxml le haría caso y lo leería mal.
        $html = (string) preg_replace('/(<meta\b[^>]*\bcharset\s*=\s*["\']?)[\w.:-]+/i', '$1utf-8', self::aUtf8($html));
        ZipDeLibro::sinAvisosDeXml(static fn (): bool => $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT));
        return $doc;
    }

    /**
     * El XHTML de un EPUB tendría que venir en UTF-8, pero los hay en UTF-16 y, en EPUB viejos, en la codificación que dice su
     * primera línea («encoding="windows-1251"»). Si no la dice, o no existe, se adivina como en un .txt.
     */
    private static function aUtf8(string $html): string
    {
        if (!mb_check_encoding($html, 'UTF-8') && preg_match('/^\s*<\?xml[^>]*\bencoding\s*=\s*["\']([\w.:-]+)/i', $html, $m) === 1
            && preg_match('/^(?:utf|iso-8859-1$|us-ascii$)/i', $m[1]) !== 1) {
            try {
                return mb_convert_encoding($html, 'UTF-8', $m[1]);
            } catch (\ValueError) {
                // una codificación que PHP no conoce
            }
        }
        return Normalizador::aUtf8($html);
    }

    /**
     * El texto de un nodo como lo lee una persona: sin lo que no se lee (script, style, math, svg…) y con un
     * espacio donde hay un <br> o empieza otro bloque (textContent hace lo contrario: junta «uno<br/>dos» en «unodos» y suma el script).
     */
    public static function de(\DOMNode $nodo): string
    {
        $texto = '';
        foreach ($nodo->childNodes as $hijo) {
            if ($hijo instanceof \DOMText) {
                $texto .= $hijo->nodeValue;
            } elseif ($hijo instanceof \DOMElement) {
                $etiqueta = strtolower($hijo->nodeName);
                if ($etiqueta === 'br') {
                    $texto .= ' ';
                } elseif (!self::seOmite($hijo)) {
                    $texto .= in_array($etiqueta, self::BLOQUES, true) ? ' ' . self::de($hijo) . ' ' : self::de($hijo);
                }
            }
        }
        return $texto;
    }

    /**
     * Si un bloque es una línea del índice impreso: todo su texto son enlaces a otra parte del libro. Repite los títulos de los
     * capítulos, así que se citaba en vez del capítulo que nombra.
     */
    public static function esLineaDeIndice(\DOMElement $nodo): bool
    {
        $enlazado = '';
        foreach ($nodo->getElementsByTagName('a') as $enlace) {
            if (preg_match('/^(?![a-z][a-z0-9+.-]*:)./i', $enlace->getAttribute('href')) === 1) {
                $enlazado .= $enlace->textContent;
            }
        }
        $sinEspacios = static fn (string $t): string => (string) preg_replace('/\s+/u', '', $t);
        return $sinEspacios($enlazado) !== '' && $sinEspacios($enlazado) === $sinEspacios($nodo->textContent);
    }

    /** Si un elemento no es texto que se lea: script, estilos, lo oculto, la lectura de un ideograma, la llamada de una nota… */
    public static function seOmite(\DOMElement $nodo): bool
    {
        $etiqueta = strtolower($nodo->nodeName);
        if (in_array($etiqueta, self::OMITIR, true) || $nodo->hasAttribute('hidden')
            || str_contains($nodo->getAttribute('class'), self::LICENCIA)) {
            return true;
        }
        $tipos = preg_split('/\s+/', $nodo->getAttribute('epub:type') . ' ' . $nodo->getAttribute('role')) ?: [];
        return array_intersect($tipos, self::MARCAS) !== [] || self::esLlamadaDeNota($nodo, $etiqueta);
    }

    /**
     * La llamada de una nota sin epub:type, como la escriben casi todos los EPUB 2: un enlace «[12]», o un número o asteriscos
     * con enlace, en superíndice o hacia algo que se llama nota («#linknote-12», «#fn12»). Sin quitarla, «palabra<sup>12</sup>» se leería «palabra12» y no se encontraría. «m<sup>2</sup>»,
     * sin enlace, se queda.
     */
    private static function esLlamadaDeNota(\DOMElement $nodo, string $etiqueta): bool
    {
        if ($etiqueta !== 'a' && $etiqueta !== 'sup') {
            return false;
        }
        $texto = self::limpiar($nodo->textContent);
        if ($etiqueta === 'a' && $nodo->hasAttribute('href') && preg_match('/^\[(\d{1,4}|\*{1,4})\]$/', $texto) === 1) {
            return true;
        }
        return preg_match('/^[\[(]?(\d{1,4}|\*{1,4})[\])]?$/', $texto) === 1
            && ($nodo->getElementsByTagName($etiqueta === 'a' ? 'sup' : 'a')->length > 0
                || preg_match('/#.*(?:note|nota|fu(?:ss|ß)|fn|ftn)/i', $nodo->getAttribute('href')) === 1);
    }

    /** Espacios (también el que no parte) y saltos de línea a un solo espacio, y sin guiones opcionales («caza&shy;dor»). En chino y japonés, un salto de línea no es nada. */
    public static function limpiar(string $texto): string
    {
        return trim((string) preg_replace([Lineas::INVISIBLES, Lineas::SALTO_ENTRE_ANCHOS, '/\s+/u'], ['', '', ' '], $texto));
    }
}
