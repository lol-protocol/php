<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

/**
 * Del XHTML de un capítulo EPUB a pasajes: un pasaje por párrafo (los muy cortos se unen), cada uno con
 * el capítulo en que está. Epub abre el zip y resuelve las rutas; TextoDeXhtml lee el HTML; aquí se decide qué es capítulo y qué es párrafo.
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
        $cuerpo = TextoDeXhtml::documento($html)->getElementsByTagName('body')->item(0);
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
        return TextoPlano::esNumeroDeCapitulo($texto) || TextoPlano::abreCapituloEnCualquierIdioma($texto);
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
                $bloques[] = [$etiqueta <= 'h3' || self::esCapitulo($texto) ? 'encabezado' : 'parrafo', $texto];
            } elseif ($tieneBloques) {
                self::recorrer($hijo, $bloques);
            } elseif (!TextoDeXhtml::esLineaDeIndice($hijo)) {
                $bloques[] = ['parrafo', TextoDeXhtml::limpiar(TextoDeXhtml::de($hijo))];
            }
        }
        self::vaciar($enLinea, $bloques);
    }

    /** @param list<array{0:string, 1:string}> $bloques */
    private static function vaciar(string &$enLinea, array &$bloques): void
    {
        $texto = TextoDeXhtml::limpiar($enLinea);
        if ($texto !== '') {
            $bloques[] = ['parrafo', $texto];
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
