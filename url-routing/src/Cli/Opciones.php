<?php

declare(strict_types=1);

namespace App\Cli;

/**
 * Lee una opción «--nombre=valor» de la línea de comandos. Cada `Argumentos` de bin/ la usa en vez de escribir su
 * propia expresión regular: devuelve el valor si el argumento es esa opción, y null si es otra cosa.
 */
final class Opciones
{
    /** `--meses=12` → 12; solo dígitos (un `--meses=-1` o `--meses=x` no es la opción). */
    public static function entero(string $argumento, string $nombre): ?int
    {
        $valor = self::valor($argumento, $nombre, '\d+');

        return $valor === null ? null : (int)$valor;
    }

    /**
     * `--destino=/var/copias` → «/var/copias». `$patron` restringe lo que vale (por omisión, cualquier texto no vacío,
     * también con saltos de línea).
     */
    public static function valor(string $argumento, string $nombre, string $patron = '.+'): ?string
    {
        return preg_match('/^--' . preg_quote($nombre, '/') . "=({$patron})$/s", $argumento, $m) === 1 ? $m[1] : null;
    }
}
