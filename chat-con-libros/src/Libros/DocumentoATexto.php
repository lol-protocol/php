<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

/**
 * Un documento ya leído (un Word o un PDF) como lo espera TextoPlano: sus datos, «# » en cada capítulo y una línea en blanco entre
 * párrafos. El título y el autor que diga el propio texto («Título: …») mandan sobre los del archivo.
 *
 * @phpstan-type Parrafo array{clase:string, texto:string}
 */
final class DocumentoATexto
{
    public const TITULO = 'titulo';
    public const CAPITULO = 'capitulo';
    public const TEXTO = 'texto';

    /** Cuántos párrafos del principio pueden decir «Título:» o «Autor:» (ver TextoPlano). */
    private const PARRAFOS_CON_DATOS = 10;

    /**
     * @param list<Parrafo> $parrafos
     * @param string $titulo el de las propiedades del documento, o vacío
     */
    public static function armar(array $parrafos, string $titulo, string $autor, string $nombreDeArchivo): string
    {
        foreach ($parrafos as $i => $parrafo) {
            $parrafos[$i]['clase'] = self::clase($parrafo);
        }
        if (self::esCapituloNumerado($titulo)) {
            $titulo = ''; // Word propone como título la primera línea, y con ella se perdería el primer capítulo
        }
        $dichos = [];
        foreach (explode("\n", implode("\n", array_column(array_slice($parrafos, 0, self::PARRAFOS_CON_DATOS), 'texto'))) as $linea) {
            $dichos[] = EtiquetasDeLibro::metadato($linea)[0] ?? '';
        }
        $portada = array_search(self::TITULO, array_column($parrafos, 'clase'), true);
        if ($portada !== false) {
            $titulo = self::enUnaLinea($parrafos[$portada]['texto']);
        }

        $lineas = [];
        if (!in_array('titulo', $dichos, true)) {
            $titulo = $titulo !== '' ? $titulo : Libro::nombreLegible(CarpetaDeLibros::sinExtension($nombreDeArchivo), '');
            $lineas[] = "Title: $titulo";
        }
        if (!in_array('autor', $dichos, true) && $autor !== '') {
            $lineas[] = "Author: $autor";
        }
        foreach ($parrafos as $i => $parrafo) {
            // El título y el nombre del autor en la portada no son texto del libro.
            if ($i === $portada || ($i < self::PARRAFOS_CON_DATOS && in_array(self::enUnaLinea($parrafo['texto']), [$titulo, $autor], true))) {
                continue;
            }
            $lineas[] = '';
            $lineas[] = $parrafo['clase'] === self::CAPITULO ? '# ' . self::enUnaLinea($parrafo['texto']) : self::sinAlmohadilla($parrafo['texto']);
        }
        return implode("\n", $lineas) . "\n";
    }

    /**
     * La clase de un párrafo, corregida por su texto: un «Capítulo 2» con el estilo del título del libro es un capítulo, y un encabezado
     * más largo que cualquier título es texto (alguien puso el estilo a todo el capítulo).
     *
     * @param Parrafo $parrafo
     */
    private static function clase(array $parrafo): string
    {
        return match (true) {
            mb_strlen($parrafo['texto']) > EtiquetasDeLibro::LARGO_MAXIMO => self::TEXTO,
            $parrafo['clase'] === self::TITULO && self::esCapituloNumerado(self::enUnaLinea($parrafo['texto'])) => self::CAPITULO,
            default => $parrafo['clase'],
        };
    }

    /** «Capítulo 1: La tienda» o «第一章», pero no «Chapterhouse» ni «Chapter House», que son títulos de libros. */
    private static function esCapituloNumerado(string $texto): bool
    {
        return preg_match('/^(?:\S+ +(?:\d|[IVXLCDM]+\b)|第)/u', $texto) === 1 && EtiquetasDeLibro::abreCapitulo($texto);
    }

    /** «#1 en ventas» es texto: delante lleva un signo invisible (U+2060), para que TextoPlano no lo tome por un capítulo. */
    private static function sinAlmohadilla(string $texto): string
    {
        return (string) preg_replace('/^(?=#)/m', "\u{2060}", $texto);
    }

    private static function enUnaLinea(string $texto): string
    {
        return str_replace("\n", ' ', $texto);
    }
}
