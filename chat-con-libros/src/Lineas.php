<?php
declare(strict_types=1);

namespace ChatLibros;

/** Lo que se repetía en cada lector de archivos de texto de datos/: partir en líneas y saltar las vacías y los comentarios. */
final class Lineas
{
    /** @return list<string> las líneas de un texto, con cualquier salto de línea (\r\n, \n o \r) */
    public static function de(string $texto): array
    {
        return preg_split('/\r\n|\n|\r/', $texto) ?: [];
    }

    /** @return list<string> las líneas que no están vacías ni empiezan con «#» (sin recortarlas) */
    public static function utiles(string $texto): array
    {
        return array_values(array_filter(
            self::de($texto),
            static fn (string $l): bool => ($t = ltrim($l)) !== '' && $t[0] !== '#',
        ));
    }
}
