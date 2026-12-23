<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/** Lo que se repetía en cada lector de archivos de texto de datos/: partir en líneas y saltar las vacías y los comentarios. */
final class Lineas
{
    /** @return list<string> las líneas de un texto, con cualquier salto de línea (\r\n, \n o \r) */
    public static function de(string $texto): array
    {
        return preg_split('/\r\n|\n|\r/', $texto) ?: [];
    }

    /**
     * El texto sin los espacios de los lados, también los que trim() no conoce: el espacio ancho «　» con que se sangra
     * en chino y japonés, el que no se parte y los demás de Unicode. Java: Lineas.recortar.
     */
    public static function recortar(string $texto): string
    {
        return preg_replace('/^[\p{Z}\p{Cc}]+|[\p{Z}\p{Cc}]+$/Du', '', $texto) ?? trim($texto);
    }

    /** @return list<string> las líneas que no están vacías ni empiezan con «#» (sin recortarlas) */
    public static function utiles(string $texto): array
    {
        return array_values(array_filter(
            self::de($texto),
            static fn (string $l): bool => ($t = self::recortar($l)) !== '' && $t[0] !== '#',
        ));
    }

    /**
     * Las filas de un texto de datos separado por tabuladores: cada línea útil, partida en campos.
     *
     * @param int $campos cuántos campos como máximo (el último se queda con el resto de la línea); sin tope por defecto
     * @return list<list<string>>
     */
    public static function filas(string $texto, int $campos = PHP_INT_MAX): array
    {
        return array_map(static fn (string $l): array => explode("\t", $l, $campos), self::utiles($texto));
    }

    /** @return list<string> las líneas útiles de un archivo (ninguna si no se puede leer) */
    public static function delArchivo(string $ruta): array
    {
        return self::utiles(Normalizador::leer($ruta) ?? '');
    }

    /** @return list<list<string>> las filas de un archivo de datos con tabuladores (ninguna si no se puede leer) */
    public static function filasDelArchivo(string $ruta, int $campos = PHP_INT_MAX): array
    {
        return self::filas(Normalizador::leer($ruta) ?? '', $campos);
    }

    /** @return list<string> las opciones de un valor de un perfil, separadas por «|» (ninguna si está vacío) */
    public static function opciones(string $valor): array
    {
        return $valor === '' ? [] : explode('|', $valor);
    }
}
