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

    /**
     * @return array{texto:string, capitulos:int, avisos:list<string>}
     */
    public static function convertir(string $bytes): array
    {
        $avisos = [];
        $texto = str_replace(["\r\n", "\r"], "\n", Normalizador::aUtf8($bytes));
        $titulo = $autor = $codigo = '';

        // Un título largo puede partir la marca en varias líneas.
        $inicio = preg_match('/' . sprintf(TextoPlano::MARCA_DE_GUTENBERG, 'START') . '(?:[^*\n]|\*(?!\*\*)|\n(?!\s*\n)){0,600}\*{3}[ \t]*$/mi', $texto, $marcaInicial, PREG_OFFSET_CAPTURE);
        $fin = preg_match('/' . sprintf(TextoPlano::MARCA_DE_GUTENBERG, 'END') . '/mi', $texto, $marcaFinal, PREG_OFFSET_CAPTURE);
        if ($inicio === 1 && $fin === 1 && $marcaFinal[0][1] > $marcaInicial[0][1]) {
            $encabezado = substr($texto, 0, $marcaInicial[0][1]);
            $desde = $marcaInicial[0][1] + strlen($marcaInicial[0][0]);
            $cuerpo = substr($texto, $desde, $marcaFinal[0][1] - $desde);
            $titulo = self::campo($encabezado, 'Title');
            $autor = self::campo($encabezado, 'Author');
            $codigo = self::IDIOMAS[strtolower(trim(explode(',', self::campo($encabezado, 'Language'))[0]))] ?? '';
        } else {
            $cuerpo = $texto;
            $avisos[] = 'no encontré las marcas de Project Gutenberg: uso todo el archivo y sin título ni autor.';
        }

        $capitulos = CapitulosDeGutenberg::partir(explode("\n", $cuerpo));
        $conTexto = array_values(array_filter($capitulos, static fn (array $capitulo): bool => $capitulo['parrafos'] !== []));
        $delante = $conTexto !== [] && $conTexto[0]['titulo'] === '' ? array_shift($conTexto) : null;
        if (count($conTexto) < 3 && $delante !== null) {
            array_unshift($conTexto, $delante);       // casi sin capítulos: se conserva todo, el principio también
        }
        if ($conTexto === []) {
            $avisos[] = 'el archivo no tiene texto que leer.';
        } elseif (count($conTexto) === 1 && $conTexto[0]['titulo'] === '') {
            $avisos[] = 'no encontré capítulos: el libro queda sin ellos (todo se citará como «Inicio», en el idioma del libro).';
        }

        $salida = [];
        foreach (['Title' => $titulo, 'Author' => $autor, 'Language' => $codigo] as $campo => $valor) {
            if ($valor !== '') {
                $salida[] = "$campo: $valor";
            }
        }
        $n = 0;
        $hayTexto = false;
        foreach ($conTexto as $capitulo) {
            $salida[] = '';
            if ($capitulo['titulo'] !== '') {
                $n++;
                $salida[] = '# ' . $capitulo['titulo'];
                $salida[] = '';
            }
            foreach ($capitulo['parrafos'] as $parrafo) {
                $parrafo = self::sinMarcas($parrafo);
                if (TextoPlano::seLeeComoEncabezado($parrafo, $hayTexto)) {
                    $avisos[] = 'una línea del cuerpo parece un encabezado y se leerá como tal: ' . mb_substr($parrafo, 0, 60);
                }
                $salida[] = $parrafo;
                $hayTexto = $n > 0;
                $salida[] = '';
            }
        }
        return ['texto' => rtrim(implode("\n", $salida)) . "\n", 'capitulos' => $n, 'avisos' => $avisos];
    }

    /** Las marcas del texto plano de Gutenberg: «_cursiva_» queda sin guiones bajos, y «--» pasa a la raya «—» que representa. */
    private static function sinMarcas(string $parrafo): string
    {
        return (string) preg_replace(['/(?<![\p{L}\p{N}_])_([^_]+)_(?![\p{L}\p{N}_])/u', '/(?<!-)--(?!-)/'], ['$1', '—'], $parrafo);
    }

    /** El valor de «Campo: valor» en el encabezado de Gutenberg, o vacío. Un título largo sigue en las líneas de abajo, con sangría. */
    private static function campo(string $encabezado, string $campo): string
    {
        return preg_match('/^' . $campo . ':[ \t]*(\S.*(?:\n[ \t]+(?![A-Z][\w ]+:)\S.*)*)/mi', $encabezado, $m) === 1
            ? trim((string) preg_replace('/\s+/u', ' ', $m[1]))
            : '';
    }
}
