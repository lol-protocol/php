<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Plegado;

/**
 * Lee un libro en texto plano: «Título:», «Autor:» e «Idioma:» como metadatos (en cualquier idioma con perfil),
 * capítulos con «#» o con «Capítulo N», y un pasaje por párrafo.
 *
 * @phpstan-import-type Pasaje from Libro
 */
final class TextoPlano
{
    public static function leer(string $texto): Libro
    {
        // Quita el BOM de UTF-8 si el archivo lo trae.
        if (str_starts_with($texto, "\xEF\xBB\xBF")) {
            $texto = substr($texto, 3);
        }

        $texto = self::sinFurigana($texto);
        $etiquetas = self::etiquetasDeTodosLosIdiomas();
        $titulo = '';
        $autor = '';
        $codigo = '';
        $pasajes = [];
        $capitulo = ''; // Libro::armar le pone nombre en el idioma del libro
        $parrafo = [];
        $vistos = [];
        $enMarca = false; // dentro de una marca de inicio que el título parte en varias líneas

        foreach (Lineas::de($texto) as $linea) {
            $l = Lineas::recortar($linea);

            if ($enMarca) {
                $enMarca = $l !== '' && !str_ends_with($l, '***');
                continue;
            }
            $marca = self::marcaDeGutenberg($l);
            if ($marca === 'END') {
                break; // lo que sigue es la licencia
            }
            if ($marca === 'START') {
                // Lo de antes es el encabezado: de él solo valen el título, el autor y el idioma, ya leídos.
                [$pasajes, $capitulo, $parrafo, $vistos] = [[], '', [], []];
                $enMarca = !str_ends_with($l, '***');
                continue;
            }

            if ($l === '') {
                self::cerrarParrafo($parrafo, $pasajes, $capitulo);
            } elseif (($meta = self::metadato($l, $etiquetas)) !== null) {
                [$clave, $valor] = $meta;
                match ($clave) {
                    'titulo' => $titulo = $valor,
                    'autor' => $autor = $valor,
                    default => $codigo = strtolower($valor),
                };
            } elseif (str_starts_with($l, '#') || self::abreCapitulo($l, $etiquetas)) {
                self::cerrarParrafo($parrafo, $pasajes, $capitulo);
                $capitulo = Libro::numerarRepetido(Lineas::recortar(ltrim($l, '# ')), $vistos);
            } else {
                $parrafo[] = $l;
            }
        }
        self::cerrarParrafo($parrafo, $pasajes, $capitulo);

        return Libro::armar($titulo, $autor, $pasajes, $codigo);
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
     * «Título: X» → ['titulo', 'X']; null si la línea no es un metadato. La etiqueta es lo que
     * hay antes de los dos puntos (de ancho normal o completo), sin importar mayúsculas ni
     * marcas, y puede ser de cualquier idioma con perfil.
     *
     * @param array{titulo:list<string>, autor:list<string>, idioma:list<string>, capitulo:list<string>, regex:list<string>} $etiquetas
     * @return array{string,string}|null
     */
    private static function metadato(string $linea, array $etiquetas): ?array
    {
        if (preg_match('/^([^:：]{1,30}?)\s*[:：]\s*(.*)$/u', $linea, $m) !== 1) {
            return null;
        }
        $etiqueta = Plegado::plegar($m[1]);
        foreach (['titulo', 'autor', 'idioma'] as $clave) {
            if (in_array($etiqueta, $etiquetas[$clave], true)) {
                return [$clave, Lineas::recortar($m[2])];
            }
        }
        return null;
    }

    /** Si, dentro de un libro, la línea se leería como metadato («Titre: …») o como encabezado y no como texto. */
    public static function seLeeComoEncabezado(string $linea): bool
    {
        $linea = Lineas::recortar($linea);
        return str_starts_with($linea, '#') || self::metadato($linea, self::etiquetasDeTodosLosIdiomas()) !== null
            || self::abreCapituloEnCualquierIdioma($linea);
    }

    /** Si una línea abre un capítulo según las palabras de todos los idiomas con perfil («Chapter 3», «Kapitel 3», «第一章»…). */
    public static function abreCapituloEnCualquierIdioma(string $linea): bool
    {
        return self::abreCapitulo(Lineas::recortar($linea), self::etiquetasDeTodosLosIdiomas());
    }

    /** Si una línea es solo un número de capítulo, romano o arábigo: «IV», «12.». */
    public static function esNumeroDeCapitulo(string $linea): bool
    {
        return preg_match('/^(?:[IVXLCDM]+|\d{1,3})\.?$/', $linea) === 1;
    }

    /** Cuántas letras del comienzo de una línea se miran para saber si abre un capítulo (la palabra más larga tiene 8). */
    public const LETRAS_DE_ENCABEZADO = 60;

    /**
     * Si la línea abre un capítulo: empieza con la palabra «capítulo» de algún idioma seguida de
     * un espacio, una cifra o dos puntos, o con una forma como «第一章».
     *
     * @param array{titulo:list<string>, autor:list<string>, idioma:list<string>, capitulo:list<string>, regex:list<string>} $etiquetas
     */
    private static function abreCapitulo(string $linea, array $etiquetas): bool
    {
        // Solo importa el comienzo: plegar un párrafo entero para mirar sus primeras letras era lo más caro de leer un libro.
        $plano = Plegado::plegar(mb_substr($linea, 0, self::LETRAS_DE_ENCABEZADO));
        foreach ($etiquetas['capitulo'] as $palabra) {
            if (str_starts_with($plano, $palabra)) {
                $siguiente = mb_substr($plano, mb_strlen($palabra), 1);
                if ($siguiente === '' || preg_match('/^[\s\d:：]$/u', $siguiente) === 1) {
                    return true;
                }
            }
        }
        foreach ($etiquetas['regex'] as $regex) {
            if (preg_match('/' . str_replace('/', '\/', $regex) . '/u', $linea) === 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * Las etiquetas de todos los perfiles juntas: un libro puede decir «Title:» sin decir de qué
     * idioma es, y el idioma se detecta después, con el texto.
     *
     * @return array{titulo:list<string>, autor:list<string>, idioma:list<string>, capitulo:list<string>, regex:list<string>}
     */
    private static function etiquetasDeTodosLosIdiomas(): array
    {
        static $juntas = null;
        if ($juntas === null) {
            $juntas = ['regex' => []];
            foreach (['titulo', 'autor', 'idioma', 'capitulo'] as $clave) {
                $deCadaIdioma = array_map(static fn (Idioma $i): array => $i->etiquetas($clave), Idioma::todos());
                $juntas[$clave] = array_values(array_unique(array_map(Plegado::plegar(...), array_merge(...$deCadaIdioma))));
            }
            foreach (Idioma::todos() as $idioma) {
                if ($idioma->capituloRegex() !== null) {
                    $juntas['regex'][] = $idioma->capituloRegex();
                }
            }
        }
        return $juntas;
    }
}
