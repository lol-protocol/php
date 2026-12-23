<?php
declare(strict_types=1);

namespace ChatLibros;

/**
 * Dónde está cada cosa en disco: la única que sabe cómo se reparten las carpetas (ver datos/README.md).
 * Las demás clases piden aquí la ruta en vez de armarla con dirname(__DIR__), que dependía de cuántas carpetas
 * hundía cada archivo.
 */
final class Rutas
{
    /** Los cuentos de ejemplo, versionados. */
    public const EJEMPLOS = 'datos/estaticos/ejemplos';

    /** El cuento de ejemplo que se usa cuando no se elige libro, y en los vectores de paridad con Java. */
    public const LIBRO_DE_MUESTRA = self::EJEMPLOS . '/muestra.txt';

    /** Los libros de la persona, fuera de git. */
    public const MIS_LIBROS = 'datos/dinamicos/mis-libros';

    /** La carpeta del proyecto (la que tiene src/, datos/ y bin/). */
    public static function raiz(): string
    {
        return dirname(__DIR__);
    }

    /** Perfiles de idioma, sinónimos, plegado y equivalencias: lo que el sistema necesita para funcionar. */
    public static function datosEstaticos(): string
    {
        return self::raiz() . '/datos/estaticos';
    }

    /** Un archivo o carpeta de los datos estáticos, p. ej. datoEstatico('idiomas/es.tsv'). */
    public static function datoEstatico(string $relativa): string
    {
        return self::datosEstaticos() . '/' . $relativa;
    }

    /**
     * Las carpetas donde la web y la terminal buscan libros, relativas a la raíz: son los ids de la lista.
     *
     * @var list<string>
     */
    public const CARPETAS_DE_LIBROS = [self::EJEMPLOS, self::MIS_LIBROS];
}
