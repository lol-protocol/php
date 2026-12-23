<?php
declare(strict_types=1);

namespace ChatLibros\Consola;

/** Lo que repetían los scripts de bin/: decir por la salida de errores qué salió mal y terminar, y revisar los argumentos. */
final class Consola
{
    /** Escribe el mensaje en STDERR (con un solo salto de línea al final) y termina con ese código. */
    public static function fallar(string $mensaje, int $codigo = 1): never
    {
        fwrite(STDERR, rtrim($mensaje) . "\n");
        exit($codigo);
    }

    /** Escribe un archivo entero, o falla diciendo cuál no se pudo escribir. */
    public static function escribir(string $ruta, string $contenido): void
    {
        if (@file_put_contents($ruta, $contenido) === false) {
            self::fallar("No pude escribir $ruta");
        }
    }

    /**
     * Lo que devuelve $accion; si no se puede (un libro que no existe o no se lee), dice por qué y termina.
     *
     * @template T
     * @param callable(): T $accion
     * @return T
     */
    public static function intentar(callable $accion): mixed
    {
        try {
            return $accion();
        } catch (\RuntimeException $e) {
            self::fallar($e->getMessage());
        }
    }

    /**
     * Termina con el uso si hay algún argumento que no sea una de las opciones.
     *
     * @param list<string> $argv
     * @param list<string> $opciones
     */
    public static function soloOpciones(array $argv, array $opciones, string $uso): void
    {
        foreach (array_diff(array_slice($argv, 1), $opciones) as $argumento) {
            self::fallar("Argumento desconocido: $argumento\n$uso", 2);
        }
    }
}
