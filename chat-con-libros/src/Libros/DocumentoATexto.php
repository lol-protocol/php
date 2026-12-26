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
