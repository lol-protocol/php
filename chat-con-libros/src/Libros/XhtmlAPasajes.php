<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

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

    /** Un encabezado más largo que esto no se toma como título de capítulo. */
    private const TITULO_MAXIMO = 120;

    private const BLOQUES = [
        'p', 'div', 'section', 'article', 'body', 'blockquote', 'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'pre', 'figure', 'figcaption',
        'header', 'footer', 'aside', 'main', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr',
    ];

    private const OMITIR = ['script', 'style', 'head', 'nav', 'svg', 'math', 'noscript', 'template'];

    /**
     * Los párrafos de un archivo XHTML, cada uno con el capítulo en que está. Un encabezado h1–h3 abre
     * capítulo (y no es un pasaje); el título de la tabla de contenido manda sobre el primer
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
                $valido = $texto !== '' && mb_strlen($texto) <= self::TITULO_MAXIMO;
                $contenido = $tituloToc !== null && !$vistoEncabezado
                    && mb_stripos($tituloToc, $texto) !== false;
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
            if (in_array($etiqueta, self::OMITIR, true)) {
                continue;
            }
            if (!in_array($etiqueta, self::BLOQUES, true)) {
                $enLinea .= $etiqueta === 'br' ? ' ' : self::textoDe($hijo);
                continue;
            }
            self::vaciar($enLinea, $bloques);
            if (preg_match('/^h[1-3]$/', $etiqueta)) {
                $bloques[] = ['encabezado', self::limpiar(self::textoDe($hijo))];
            } elseif (self::tieneBloques($hijo)) {
                self::recorrer($hijo, $bloques);
            } else {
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
                $etiqueta = strtolower($hijo->nodeName);
                if ($etiqueta === 'br') {
                    $texto .= ' ';
                } elseif (!in_array($etiqueta, self::OMITIR, true)) {
                    $texto .= self::textoDe($hijo);
                }
            }
        }
        return $texto;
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
        $anterior = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        return $doc;
    }

    /** Espacios (también el que no parte) y saltos de línea a un solo espacio. */
    public static function limpiar(string $texto): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }
}
