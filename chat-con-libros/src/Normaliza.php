<?php
declare(strict_types=1);

namespace ChatLibros;

/**
 * Atajos para normalizar un texto sin tener a mano un Idioma: lo que depende del idioma
 * (palabras vacías, raíz) lo hace Idioma, y aquí se usa el español si no se dice otro.
 * Lo que no depende de él —minúsculas y letras sin marcas— es Plegado.
 */
final class Normaliza
{
    /** Minúsculas y sin acentos ni otras marcas (ñ pasa a n, ß a ss). */
    public static function texto(string $s): string
    {
        return Plegado::plegar($s);
    }

    /**
     * Palabras de un texto tal como se leen (sin acentos, en minúsculas), en orden de aparición,
     * sin las palabras vacías del idioma.
     *
     * @return list<string>
     */
    public static function palabras(string $s, ?Idioma $idioma = null): array
    {
        return ($idioma ?? Idioma::cargar('es'))->palabras($s);
    }

    /**
     * Términos de búsqueda de un texto: las palabras de palabras() con la raíz aplicada.
     *
     * @return list<string>
     */
    public static function terminos(string $s, ?Idioma $idioma = null): array
    {
        return ($idioma ?? Idioma::cargar('es'))->terminos($s);
    }

    /** La raíz de una palabra ya normalizada (ver Idioma::raiz). */
    public static function raiz(string $palabra, ?Idioma $idioma = null): string
    {
        return ($idioma ?? Idioma::cargar('es'))->raiz($palabra);
    }
}
