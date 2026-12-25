<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Normalizador;

/**
 * Del XHTML de un capítulo EPUB a pasajes: un pasaje por párrafo (los muy cortos se unen), cada uno con
 * el capítulo en que está. Epub abre el zip y resuelve las rutas; este archivo solo sabe leer el HTML.
 *
 * @phpstan-import-type Pasaje from Libro
 */
final class XhtmlAPasajes
{
    /** Un párrafo de menos de tantos caracteres se une con el siguiente del mismo capítulo. */
    public const PASAJE_MINIMO = 200;

    /** Una unión no pasa de tantos caracteres. */
    public const PASAJE_MAXIMO = 900;

    /** Un encabezado más largo que esto no se toma como título de capítulo (los del Quijote pasan de 200 caracteres). */
    private const TITULO_MAXIMO = 400;

    private const BLOQUES = [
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

    /**
     * Los párrafos de un archivo XHTML, cada uno con el capítulo en que está. Un encabezado h1–h3 (o uno menor que diga
     * «IV» o «Capítulo 4») abre capítulo, y no es un pasaje; el título de la tabla de contenido manda sobre el primer
     * encabezado si lo incluye («Capítulo 1: El relojero» sobre «Capítulo 1»). Lo que no tiene ni uno ni otro
     * queda con el capítulo vacío.
     *
     * @return list<Pasaje>
     */
    public static function pasajes(string $html, ?string $tituloToc): array
    {
        $cuerpo = self::htmlADom($html)->getElementsByTagName('body')->item(0);
        if ($cuerpo === null) {
            return [];
        }
        $bloques = [];
        self::recorrer($cuerpo, $bloques);

        $tituloToc = $tituloToc !== null ? self::sinPieDeIlustracion($tituloToc) : null;
        $capitulo = $tituloToc ?? '';
        $vistoEncabezado = false;
        $pasajes = [];
        foreach ($bloques as [$tipo, $texto]) {
            if ($tipo === 'encabezado') {
                $texto = self::sinPieDeIlustracion($texto);
                if ($texto === '') {
                    continue; // un encabezado que es solo una imagen
                }
                $valido = mb_strlen($texto) <= self::TITULO_MAXIMO;
                $contenido = $tituloToc !== null && !$vistoEncabezado
                    && self::contiene($tituloToc, $texto);
                if ($valido && !$contenido) {
                    $capitulo = $texto;
                }
                $vistoEncabezado = true;
            } elseif ($texto !== '' && !preg_match('/^\d{1,4}$/', $texto)) {
                $pasajes[] = ['capitulo' => $capitulo, 'texto' => $texto];
            }
        }
        return $pasajes;
    }

    /** Si el texto de un encabezado menor (h4–h6) es el de un capítulo: un número solo, o «Capítulo 4» en cualquier idioma. */
    private static function esCapitulo(string $texto): bool
    {
        return preg_match('/^(?:[IVXLCDM]+|\d{1,3})\.?$/', $texto) === 1 || TextoPlano::abreCapituloEnCualquierIdioma($texto);
    }

    /** Si un título trae a otro como palabra entera: «Capítulo 1: El relojero» trae «Capítulo 1», y «PRIMERA PARTE» no trae «I». */
    private static function contiene(string $titulo, string $parte): bool
    {
        $letra = '[\p{Latin}\p{Cyrillic}\p{N}]';
        return preg_match("/(?<!$letra)" . preg_quote($parte, '/') . "(?!$letra)/iu", $titulo) === 1;
    }

    /**
     * Quita el pie de una ilustración que algunas ediciones ilustradas de Project Gutenberg dejan pegado delante del título,
     * en su tabla de contenido y dentro del propio encabezado: «I hope Mr. Bingley will like it. CHAPTER II.» queda en «CHAPTER II.». Solo si el título
     * termina en una palabra de capítulo en MAYÚSCULAS y un número, y lo de delante trae alguna minúscula (un pie es una
     * frase; «BOOK I CHAPTER 1» es un título y no se toca).
     */
    public static function sinPieDeIlustracion(string $titulo): string
    {
        $palabra = 'CHAPTER|CAP[ÍI]TULO|CHAPITRE|KAPITEL|CAPITOLO|HOOFDSTUK';
        if (preg_match('/^(.{3,}?)\s+((?:' . $palabra . ')) ?([IVXLCDM]+|\d{1,3})\.?$/u', $titulo, $m) !== 1
            || preg_match('/\p{Ll}/u', $m[1]) !== 1) {
            return $titulo;
        }
        return $m[2] . ' ' . $m[3] . (str_ends_with($titulo, '.') ? '.' : '');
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
            if (self::seOmite($hijo)) {
                continue;
            }
            // Un <a> o un <span> que envuelve párrafos o encabezados no es texto en línea: se recorre.
            $tieneBloques = self::tieneBloques($hijo);
            if (!$tieneBloques && !in_array($etiqueta, self::BLOQUES, true)) {
                $enLinea .= $etiqueta === 'br' ? ' ' : self::textoDe($hijo);
                continue;
            }
            self::vaciar($enLinea, $bloques);
            if (preg_match('/^h[1-6]$/', $etiqueta)) {
                $texto = self::limpiar(self::textoDe($hijo));
                $bloques[] = [$etiqueta <= 'h3' || self::esCapitulo($texto) ? 'encabezado' : 'parrafo', $texto];
            } elseif ($tieneBloques) {
                self::recorrer($hijo, $bloques);
            } elseif (!self::esLineaDeIndice($hijo)) {
                $bloques[] = ['parrafo', self::limpiar(self::textoDe($hijo))];
            }
        }
        self::vaciar($enLinea, $bloques);
    }

    /**
     * El texto de un nodo como lo lee una persona: sin lo que no se lee (script, style, math, svg…) y con un
     * espacio donde hay un <br> (textContent hace lo contrario: junta «uno<br/>dos» en «unodos» y suma el script).
     */
    private static function textoDe(\DOMNode $nodo): string
    {
        $texto = '';
        foreach ($nodo->childNodes as $hijo) {
            if ($hijo instanceof \DOMText) {
                $texto .= $hijo->nodeValue;
            } elseif ($hijo instanceof \DOMElement) {
                if (strtolower($hijo->nodeName) === 'br') {
                    $texto .= ' ';
                } elseif (!self::seOmite($hijo)) {
                    $texto .= self::textoDe($hijo);
                }
            }
        }
        return $texto;
    }

    /**
     * Si un bloque es una línea del índice impreso: todo su texto son enlaces a otra parte del libro. Repite los títulos de los
     * capítulos, así que se citaba en vez del capítulo que nombra.
     */
    private static function esLineaDeIndice(\DOMElement $nodo): bool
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
    private static function seOmite(\DOMElement $nodo): bool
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

    /** @param list<array{0:string, 1:string}> $bloques */
    private static function vaciar(string &$enLinea, array &$bloques): void
    {
        $texto = self::limpiar($enLinea);
        if ($texto !== '') {
            $bloques[] = ['parrafo', $texto];
        }
        $enLinea = '';
    }

    private static function tieneBloques(\DOMElement $nodo): bool
    {
        foreach ($nodo->getElementsByTagName('*') as $descendiente) {
            if (in_array(strtolower($descendiente->nodeName), self::BLOQUES, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Une los párrafos cortos con los que siguen (en el mismo capítulo) hasta llegar a
     * PASAJE_MINIMO, sin pasar de PASAJE_MAXIMO: un diálogo de frases de tres palabras no se
     * puede buscar de una en una.
     *
     * @param list<Pasaje> $pasajes
     * @return list<Pasaje>
     */
    public static function unirCortos(array $pasajes): array
    {
        $unidos = [];
        foreach ($pasajes as $pasaje) {
            $ultimo = array_key_last($unidos);
            if ($ultimo !== null && $unidos[$ultimo]['capitulo'] === $pasaje['capitulo']
                && mb_strlen($unidos[$ultimo]['texto']) < self::PASAJE_MINIMO
                && mb_strlen($unidos[$ultimo]['texto']) + 1 + mb_strlen($pasaje['texto']) <= self::PASAJE_MAXIMO) {
                $unidos[$ultimo]['texto'] .= ' ' . $pasaje['texto'];
            } else {
                $unidos[] = $pasaje;
            }
        }
        return $unidos;
    }

    /** El XHTML real trae entidades de HTML (&nbsp;, &aacute;) que el analizador de XML no conoce. */
    public static function htmlADom(string $html): \DOMDocument
    {
        $doc = new \DOMDocument();
        // Ya es UTF-8: si un <meta> dice otra cosa, libxml le haría caso y lo leería mal.
        $html = (string) preg_replace('/(<meta\b[^>]*\bcharset\s*=\s*["\']?)[\w.:-]+/i', '$1utf-8', self::aUtf8($html));
        ZipDeEpub::sinAvisosDeXml(static fn (): bool => $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT));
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

    /** Espacios (también el que no parte) y saltos de línea a un solo espacio, y sin guiones opcionales («caza&shy;dor»). */
    public static function limpiar(string $texto): string
    {
        return trim((string) preg_replace(['/\x{00AD}/u', '/\s+/u'], ['', ' '], $texto));
    }
}
