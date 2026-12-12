<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Normalizador;

/**
 * Pasa el texto de un libro de Project Gutenberg (el «Plain Text UTF-8» de cualquier idioma) al formato de este proyecto:
 * quita el encabezado y la licencia de Gutenberg, saca el título, el autor y el idioma del encabezado, y arma los
 * capítulos con las palabras de «capítulo» de todos los idiomas con perfil («Chapter I.», «CAPÍTULO PRIMERO», «Kapitel 3»…)
 * o con un número romano o arábigo solo en su línea. Lo que va antes del primer capítulo (portada, dedicatoria,
 * índice) se descarta si el libro tiene al menos tres; y un «capítulo» sin texto (una línea del índice) se descarta.
 *
 * Es una conversión por reglas: no entiende la estructura de cada libro. Si un libro tiene partes («Primera parte»),
 * se pierden, y si numera sus capítulos desde 1 en cada parte, el número se repite (revisa el resultado). Hay un
 * ejemplo de un caso a medida en _Garbage/quijote/preparar-quijote.php.
 */
final class Gutenberg
{
    /** El nombre del idioma que pone Gutenberg en «Language:» → el código del perfil. */
    private const IDIOMAS = [
        'english' => 'en', 'spanish' => 'es', 'french' => 'fr', 'portuguese' => 'pt', 'italian' => 'it',
        'german' => 'de', 'russian' => 'ru', 'chinese' => 'zh', 'japanese' => 'ja',
    ];

    /** Cuántas líneas, como mucho, puede tener el título de un capítulo que sigue a su encabezado. */
    private const LINEAS_DE_TITULO = 4;

    /** Un encabezado con caracteres chinos de más caracteres que esto ya trae su título («第一百二十回» es solo la etiqueta). */
    private const LARGO_ENCABEZADO_HAN = 8;

    /**
     * @return array{texto:string, capitulos:int, avisos:list<string>}
     */
    public static function convertir(string $bytes): array
    {
        $avisos = [];
        $texto = str_replace(["\r\n", "\r"], "\n", Normalizador::aUtf8($bytes));
        $titulo = $autor = $codigo = '';

        $inicio = preg_match('/^\*{3}\s*START OF (?:THE|THIS) PROJECT GUTENBERG EBOOK.*?\*{3}[ \t]*$/mi', $texto, $m, PREG_OFFSET_CAPTURE);
        $fin = preg_match('/^\*{3}\s*END OF (?:THE|THIS) PROJECT GUTENBERG EBOOK/mi', $texto, $f, PREG_OFFSET_CAPTURE);
        if ($inicio === 1 && $fin === 1 && $f[0][1] > $m[0][1]) {
            $encabezado = substr($texto, 0, $m[0][1]);
            $desde = $m[0][1] + strlen($m[0][0]);
            $cuerpo = substr($texto, $desde, $f[0][1] - $desde);
            $titulo = self::campo($encabezado, 'Title');
            $autor = self::campo($encabezado, 'Author');
            $codigo = self::IDIOMAS[strtolower(self::campo($encabezado, 'Language'))] ?? '';
        } else {
            $cuerpo = $texto;
            $avisos[] = 'no encontré las marcas de Project Gutenberg: uso todo el archivo y sin título ni autor.';
        }

        $capitulos = self::capitulos(explode("\n", $cuerpo));
        $conTexto = array_values(array_filter($capitulos, static fn (array $c): bool => $c['parrafos'] !== []));
        $delante = $conTexto !== [] && $conTexto[0]['titulo'] === '' ? array_shift($conTexto) : null;
        if (count($conTexto) < 3 && $delante !== null) {
            array_unshift($conTexto, $delante);       // casi sin capítulos: se conserva todo, el principio también
        }
        if ($conTexto === []) {
            $avisos[] = 'el archivo no tiene texto que leer.';
        } elseif (count($conTexto) === 1 && $conTexto[0]['titulo'] === '') {
            $avisos[] = 'no encontré capítulos: el libro queda sin ellos (los pasajes irán a «Inicio»).';
        }

        $salida = [];
        if ($titulo !== '') {
            $salida[] = "Title: $titulo";
        }
        if ($autor !== '') {
            $salida[] = "Author: $autor";
        }
        if ($codigo !== '') {
            $salida[] = "Language: $codigo";
        }
        $n = 0;
        foreach ($conTexto as $c) {
            $salida[] = '';
            if ($c['titulo'] !== '') {
                $n++;
                $salida[] = '# ' . $c['titulo'];
                $salida[] = '';
            }
            foreach ($c['parrafos'] as $parrafo) {
                if (preg_match('/^#|^(?:title|author|language|idioma|titulo|autor)\s*:/iu', $parrafo) === 1 || Libro::esEncabezadoDeCapitulo($parrafo)) {
                    $avisos[] = 'una línea del cuerpo parece un encabezado y se leerá como tal: ' . mb_substr($parrafo, 0, 60);
                }
                $salida[] = $parrafo;
                $salida[] = '';
            }
        }
        return ['texto' => rtrim(implode("\n", $salida)) . "\n", 'capitulos' => $n, 'avisos' => $avisos];
    }

    /** El valor de «Campo: valor» en el encabezado de Gutenberg, o vacío. */
    private static function campo(string $encabezado, string $campo): string
    {
        return preg_match('/^' . $campo . ':[ \t]*(.+?)[ \t]*$/mi', $encabezado, $m) === 1 ? trim($m[1]) : '';
    }

    /**
     * @param list<string> $lineas
     * @return list<array{titulo:string, parrafos:list<string>}> el primero, con título vacío, es lo que va antes del primer capítulo
     */
    private static function capitulos(array $lineas): array
    {
        // Las líneas de solo guiones o signos de igual (el separador de algunas ediciones) no son texto.
        $lineas = array_values(array_filter($lineas, static fn (string $l): bool => preg_match('/^\s*[-=_*]{5,}\s*$/', $l) !== 1));
        $capitulos = [['titulo' => '', 'parrafos' => []]];
        $parrafo = [];
        $cerrar = static function () use (&$parrafo, &$capitulos): void {
            if ($parrafo !== []) {
                $capitulos[count($capitulos) - 1]['parrafos'][] = implode(' ', $parrafo);
                $parrafo = [];
            }
        };
        $n = count($lineas);
        for ($i = 0; $i < $n; $i++) {
            $l = trim($lineas[$i]);
            if ($l === '') {
                $cerrar();
                continue;
            }
            $anteriorVacia = $i === 0 || trim($lineas[$i - 1]) === '';
            $esNumero = $anteriorVacia && preg_match('/^(?:[IVXLCDM]+|\d{1,3})\.?$/', $l) === 1;
            // En chino, «第三回» puede venir pegado a la línea de arriba, sin línea en blanco.
            $etiquetaHan = preg_match('/\p{Han}/u', $l) === 1 && mb_strlen($l) <= self::LARGO_ENCABEZADO_HAN && Libro::esEncabezadoDeCapitulo($l);
            if (($parrafo === [] || $etiquetaHan) && ($esNumero || Libro::esEncabezadoDeCapitulo($l))) {
                $cerrar();
                // El título sigue en las líneas de abajo, hasta la primera en blanco.
                // En chino y japonés el título suele venir en la misma línea («第一回　甄士隱…»), y lo que
                // sigue es ya el texto: solo se pegan líneas si el encabezado es solo la etiqueta («第一回»).
                $titulo = $l;
                $yaTieneTitulo = preg_match('/\p{Han}/u', $l) === 1 && mb_strlen($l) > self::LARGO_ENCABEZADO_HAN;
                for ($k = 0; !$yaTieneTitulo && $k < self::LINEAS_DE_TITULO && $i + 1 < $n && trim($lineas[$i + 1]) !== ''; $k++) {
                    $titulo .= ' ' . trim($lineas[++$i]);
                }
                $capitulos[] = ['titulo' => $titulo, 'parrafos' => []];
                continue;
            }
            $parrafo[] = $l;
        }
        $cerrar();
        return $capitulos;
    }
}
