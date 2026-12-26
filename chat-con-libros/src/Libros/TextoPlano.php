<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Lineas;

/**
 * Lee un libro en texto plano: «Título:», «Autor:» e «Idioma:» como metadatos (en cualquier idioma con perfil),
 * capítulos con «#» o con «Capítulo N», y un pasaje por párrafo.
 *
 * @phpstan-import-type Pasaje from Libro
 */
final class TextoPlano
{
    /** Ver EtiquetasDeLibro. */
    public const LETRAS_DE_ENCABEZADO = EtiquetasDeLibro::LETRAS_DE_ENCABEZADO;

    /** Sin capítulos, hasta cuántos párrafos puede haber delante de «Autor:»: el encabezado de Project Gutenberg trae unos pocos. */
    private const PASAJES_DEL_ENCABEZADO = 10;

    public static function leer(string $texto): Libro
    {
        // Quita el BOM de UTF-8 si el archivo lo trae.
        if (str_starts_with($texto, "\xEF\xBB\xBF")) {
            $texto = substr($texto, 3);
        }

        $texto = self::sinFurigana($texto);
        $datos = ['titulo' => '', 'autor' => '', 'idioma' => ''];
        $pasajes = [];
        $capitulo = ''; // Libro::armar le pone nombre en el idioma del libro
        $parrafo = [];
        $vistos = [];
        $enMarca = false; // dentro de una marca de inicio que el título parte en varias líneas

        foreach (Lineas::de($texto) as $cruda) {
            $linea = Lineas::recortar($cruda);

            if ($enMarca) {
                $enMarca = $linea !== '' && !str_ends_with($linea, '***');
                continue;
            }
            $marca = self::marcaDeGutenberg($linea);
            if ($marca === 'END') {
                break; // lo que sigue es la licencia
            }
            if ($marca === 'START') {
                // Lo de antes es el encabezado: de él solo valen el título, el autor y el idioma, ya leídos.
                [$pasajes, $capitulo, $parrafo, $vistos] = [[], '', [], []];
                $enMarca = !str_ends_with($linea, '***');
                continue;
            }

            if ($linea === '' || Lineas::esAdorno($linea)) { // «* * *» o «# # #» separan escenas del mismo capítulo
                self::cerrarParrafo($parrafo, $pasajes, $capitulo);
            } elseif (($meta = self::metadatoDelEncabezado($linea, $datos, $pasajes, $capitulo)) !== null) {
                [$clave, $valor] = $meta;
                $datos[$clave] = $valor;
            } elseif (str_starts_with($linea, '#') || EtiquetasDeLibro::abreCapitulo($linea, $parrafo !== [])) {
                self::cerrarParrafo($parrafo, $pasajes, $capitulo);
                $capitulo = Libro::numerarRepetido(Lineas::recortar(ltrim($linea, '# ')), $vistos);
            } else {
                $parrafo[] = $linea;
            }
        }
        self::cerrarParrafo($parrafo, $pasajes, $capitulo);

        return Libro::armar($datos['titulo'], $datos['autor'], $pasajes, $datos['idioma']);
    }

    /** Las líneas que encierran el texto en un .txt de Project Gutenberg empiezan así, con START o END en %s. */
    public const MARCA_DE_GUTENBERG = '^\*{3}\s*%s OF (?:THE|THIS) PROJECT GUTENBERG EBOOK';

    /** «START» o «END» si la línea es una de las que encierran el texto en un .txt de Project Gutenberg; null si no. */
    private static function marcaDeGutenberg(string $linea): ?string
    {
        return preg_match('/' . sprintf(self::MARCA_DE_GUTENBERG, '(START|END)') . '/i', $linea, $m) === 1 ? strtoupper($m[1]) : null;
    }

    /**
     * Quita las marcas de Aozora Bunko, de donde salen casi todos los libros libres en japonés: la lectura de los ideogramas
     * («漢字《かんじ》», «｜山田《やまだ》») y las notas de composición («［＃７字下げ］»), que partirían las palabras. Solo si lo
     * que va entre 《》 es kana y sigue a un ideograma, o si ｜ marca dónde empieza: en chino 《》 encierra títulos.
     * Los ideogramas van por rango: en las versiones nuevas de PCRE, \p{Han} incluye también signos como «《».
     */
    private static function sinFurigana(string $texto): string
    {
        return (string) preg_replace(
            ['/［＃[^］\n]*］/u', '/｜([^《》｜\n]+)《[^》\n]+》/u', '/(?<=[々〆ヶ\x{3400}-\x{9FFF}\x{F900}-\x{FAFF}\x{20000}-\x{3FFFF}])《[ぁ-ゟァ-ヿ]+》/u'],
            ['', '$1', ''],
            $texto,
        );
    }

    /**
     * Cierra el párrafo en curso como un pasaje del capítulo vigente, si hay algo.
     *
     * @param list<string> $parrafo
     * @param list<Pasaje> $pasajes
     */
    private static function cerrarParrafo(array &$parrafo, array &$pasajes, string $capitulo): void
    {
        if ($parrafo !== []) {
            $pasajes[] = ['capitulo' => $capitulo, 'texto' => Lineas::unir($parrafo)];
            $parrafo = [];
        }
    }

    /**
     * «Autor: X» → ['autor', 'X'] si está donde van los datos del libro: al principio, y la primera vez que se dice. Más adentro
     * es texto: en una obra de teatro, «Autor: no me obligues» es lo que dice un personaje. Java hace lo mismo.
     *
     * @param array{titulo:string, autor:string, idioma:string} $datos los que ya se saben
     * @param list<Pasaje> $pasajes los que ya se leyeron
     * @return array{string,string}|null
     */
    private static function metadatoDelEncabezado(string $linea, array $datos, array $pasajes, string $capitulo): ?array
    {
        if ($pasajes !== [] && ($capitulo !== '' || count($pasajes) >= self::PASAJES_DEL_ENCABEZADO)) {
            return null;
        }
        $meta = EtiquetasDeLibro::metadato($linea);
        return $meta !== null && $datos[$meta[0]] === '' ? $meta : null;
    }

    /**
     * Si, dentro de un libro, la línea se leería como encabezado, o como metadato («Titre: …»), y no como texto.
     *
     * @param bool $yaHayTexto si delante hay un capítulo con texto: desde ahí ya no se leen metadatos
     */
    public static function seLeeComoEncabezado(string $linea, bool $yaHayTexto = false): bool
    {
        $linea = Lineas::recortar($linea);
        return (str_starts_with($linea, '#') && !Lineas::esAdorno($linea)) || (!$yaHayTexto && EtiquetasDeLibro::metadato($linea) !== null)
            || self::abreCapituloEnCualquierIdioma($linea);
    }

    /** Si una línea abre un capítulo según las palabras de todos los idiomas con perfil («Chapter 3», «Kapitel 3», «第一章»…). */
    public static function abreCapituloEnCualquierIdioma(string $linea): bool
    {
        return EtiquetasDeLibro::abreCapitulo(Lineas::recortar($linea));
    }

    /** Si una línea es solo un número de capítulo, romano o arábigo: «IV», «12.». */
    public static function esNumeroDeCapitulo(string $linea): bool
    {
        return preg_match('/^(?:[IVXLCDM]+|\d{1,3})\.?$/', $linea) === 1;
    }
}
