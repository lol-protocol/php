<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/**
 * Atajos para normalizar un texto sin tener a mano un Idioma: lo que depende del idioma
 * (palabras vacías, raíz) lo hace Idioma, y aquí se usa el español si no se dice otro.
 * Lo que no depende de él —minúsculas y letras sin marcas— es Plegado.
 */
final class Normalizador
{
    /**
     * El contenido de un archivo de texto como UTF-8, sea cual sea su codificación: UTF-16 (el
     * «Unicode» del Bloc de notas, con su marca de orden de bytes o sin ella), UTF-8 con o sin
     * marca, y, si los bytes no son UTF-8 válido, lo que diga Codificacion: UTF-8 con algo dañado, Windows-1252 o las de los
     * libros viejos en ruso, chino y japonés. Sin esto, se leían como basura sin avisar.
     * Java hace lo mismo (Normalizador.aUtf8).
     */
    public static function aUtf8(string $bytes): string
    {
        if (str_starts_with($bytes, "\xFF\xFE")) {
            return mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16LE');
        }
        if (str_starts_with($bytes, "\xFE\xFF")) {
            return mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
        }
        if (str_starts_with($bytes, "\xEF\xBB\xBF")) {
            $bytes = substr($bytes, 3);
        }
        $utf16 = Codificacion::utf16SinMarca($bytes);
        if ($utf16 !== null) {
            return mb_convert_encoding($bytes, 'UTF-8', $utf16);
        }
        return mb_check_encoding($bytes, 'UTF-8') ? $bytes : Codificacion::leer($bytes);
    }

    /**
     * El texto de un archivo, ya como UTF-8 (ver aUtf8); null si no es un archivo que se pueda leer.
     * Lo repetían Libro, Sinonimos y Equivalencias. Java: Normalizador.leer.
     */
    public static function leer(string $ruta): ?string
    {
        if (!is_file($ruta)) {
            return null;
        }
        $bytes = file_get_contents($ruta);
        return $bytes === false ? null : self::aUtf8($bytes);
    }

    /** Minúsculas y sin acentos ni otras marcas (ñ pasa a n, ß a ss). */
    public static function texto(string $texto): string
    {
        return Plegado::plegar($texto);
    }

    /**
     * Palabras de un texto tal como se leen (sin acentos, en minúsculas), en orden de aparición,
     * sin las palabras vacías del idioma.
     *
     * @return list<string>
     */
    public static function palabras(string $texto, ?Idioma $idioma = null): array
    {
        return ($idioma ?? Idioma::predeterminado())->palabras($texto);
    }

    /**
     * Términos de búsqueda de un texto: las palabras de palabras() con la raíz aplicada.
     *
     * @return list<string>
     */
    public static function terminos(string $texto, ?Idioma $idioma = null): array
    {
        return ($idioma ?? Idioma::predeterminado())->terminos($texto);
    }

    /** La raíz de una palabra ya normalizada (ver Idioma::raiz). */
    public static function raiz(string $palabra, ?Idioma $idioma = null): string
    {
        return ($idioma ?? Idioma::predeterminado())->raiz($palabra);
    }

    /** @return list<string> las palabras de un texto (solo letras) en minúsculas, con sus acentos y sin quitar ninguna */
    public static function palabrasTalCual(string $texto): array
    {
        preg_match_all('/\p{L}+/u', mb_strtolower($texto), $m);
        return $m[0];
    }
}
