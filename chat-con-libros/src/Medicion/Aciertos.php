<?php
declare(strict_types=1);

namespace ChatLibros\Medicion;

use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Normalizador;

/** Cuándo una cita acierta: si el pasaje trae la respuesta (la «clave») y qué capítulos la traen. Lo usa bin/medir.php. */
final class Aciertos
{
    public const MAX_CAPITULOS_CORRECTOS = 3;

    /** El texto plegado y rodeado de espacios, para buscar palabras enteras (en chino y japonés, para buscar la secuencia). */
    public static function plano(string $texto, Idioma $idioma): string
    {
        $plegado = Normalizador::texto($texto);
        return $idioma->esCjk()
            ? (string) preg_replace('/\s+/u', '', $plegado)
            : ' ' . trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $plegado)) . ' ';
    }

    public static function contiene(string $textoPlano, string $clave, Idioma $idioma): bool
    {
        $c = self::plano($clave, $idioma);
        return trim($c) !== '' && str_contains($textoPlano, $c);
    }

    /**
     * Si un texto, tal como está en el libro, trae alguna de las claves.
     *
     * @param list<string> $claves
     */
    public static function contieneAlguna(string $texto, array $claves, Idioma $idioma): bool
    {
        $plano = self::plano($texto, $idioma);
        foreach ($claves as $clave) {
            if (self::contiene($plano, $clave, $idioma)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param list<string> $claves
     * @return list<string> los capítulos del libro en que aparece alguna de las claves
     */
    public static function capitulosCorrectos(Libro $libro, array $claves, Idioma $idioma): array
    {
        $capitulos = [];
        foreach ($libro->pasajes as $pasaje) {
            if (self::contieneAlguna($pasaje['texto'], $claves, $idioma)) {
                $capitulos[$pasaje['capitulo']] = true;
            }
        }
        // Un capítulo titulado «12» vuelve de la clave del arreglo como número, y no coincidiría con su título.
        return array_map('strval', array_keys($capitulos));
    }
}
