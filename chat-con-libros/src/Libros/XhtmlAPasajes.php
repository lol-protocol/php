<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Lineas;

/**
 * Del XHTML de un capítulo EPUB a pasajes: un pasaje por párrafo (los muy cortos se unen), cada uno con
 * el capítulo en que está. Epub abre el zip y resuelve las rutas; BloquesDeXhtml separa encabezados y párrafos;
 * aquí se decide el capítulo de cada uno.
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
     * encabezado si lo incluye («Capítulo 1: El relojero» sobre «Capítulo 1»), y sobre los que le siguen sin texto en medio. Un número
     * y su nombre en dos encabezados seguidos son un solo título. Lo que no tiene ni uno ni otro queda con el capítulo vacío.
     *
     * @return list<Pasaje>
     */
    public static function pasajes(string $html, ?string $tituloToc): array
    {
        $tituloToc = $tituloToc !== null && self::cabeComoTitulo($tituloToc) ? self::sinPieDeIlustracion($tituloToc) : null;
        $capitulo = $tituloToc ?? '';
        $repiteToc = $tituloToc !== null; // mientras los encabezados del principio digan lo que ya dice la tabla de contenido
        $trasEncabezado = false;
        $pasajes = [];
        foreach (BloquesDeXhtml::leer($html) as [$tipo, $texto]) {
            if (Lineas::esAdorno($texto)) {
                continue; // «* * *» entre dos escenas, también si viene como encabezado
            }
            if ($tipo === BloquesDeXhtml::PARRAFO) {
                if ($texto !== '' && !preg_match('/^\d{1,4}$/', $texto)) {
                    $pasajes[] = ['capitulo' => $capitulo, 'texto' => $texto];
                    $repiteToc = $repiteToc && !$trasEncabezado;
                    $trasEncabezado = false;
                }
                continue;
            }
            $texto = self::sinPieDeIlustracion($texto);
            if ($texto === '') {
                continue; // un encabezado que es solo una imagen
            }
            $repiteToc = $repiteToc && self::cabeComoTitulo($texto) && self::contiene((string) $tituloToc, $texto);
            if (!$repiteToc && self::cabeComoTitulo($texto)) {
                $capitulo = $trasEncabezado && self::esSoloNumero($capitulo) && !BloquesDeXhtml::esCapitulo($texto)
                    ? rtrim($capitulo, '.') . ": $texto"
                    : $texto;
            }
            $trasEncabezado = true;
        }
        return $pasajes;
    }

    /** Si un título es solo el número del capítulo («IV», «Capítulo 4», «Chapter One», «第一章»), y el encabezado que sigue es su nombre. */
    private static function esSoloNumero(string $titulo): bool
    {
        return preg_match('/^(?:第\S+|(?!第)\S+(?: \S+)?)$/Du', $titulo) === 1
            && preg_match('/[:：]/u', $titulo) !== 1 && BloquesDeXhtml::esCapitulo($titulo);
    }

    /** Un archivo mal cerrado puede traer el capítulo entero dentro de un encabezado o de la tabla de contenido: eso no es un título. */
    private static function cabeComoTitulo(string $texto): bool
    {
        return mb_strlen($texto) <= self::TITULO_MAXIMO;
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
                $unidos[$ultimo]['texto'] = Lineas::unir([$unidos[$ultimo]['texto'], $pasaje['texto']]);
            } else {
                $unidos[] = $pasaje;
            }
        }
        return $unidos;
    }
}
