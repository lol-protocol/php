<?php

declare(strict_types=1);

namespace App\Support\Nucleo;

/** The .env file: NAME=value lines that fill in what the real environment leaves unset. */
final class ArchivoEnv
{
    /** @throws \RuntimeException when the file is there and cannot be read */
    public static function aplicar(string $archivo): void
    {
        // An unreadable .env must stop the request: running without it silently drops OWNER_TOKEN and falls back
        // to an empty SQLite file under var/, which looks like a working site with no data.
        $lineas = is_file($archivo) && is_readable($archivo)
            ? file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
            : false;
        if ($lineas === false) {
            throw new \RuntimeException('No se pudo leer el archivo de configuración ' . basename($archivo) . ': revisa que sea un archivo y que PHP pueda leerlo.');
        }
        foreach ($lineas as $linea) {
            // A comment, a line without «=» or one whose name is not a variable's («=x») is not a setting.
            if (preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=(.*)$/', $linea, $m) !== 1) {
                continue;
            }
            [, $clave, $valor] = $m;
            // The real environment wins: .env only fills in what's unset.
            if (getenv($clave) !== false) {
                continue;
            }
            putenv($clave . '=' . self::sinComillas(trim($valor)));
        }
    }

    /**
     * A value of the .env without the quotes that wrap it. Only a pair that opens and closes it: a command that ends in
     * a quoted argument (COPIAS_ENVIAR=rsync {archivo} "host:/mis copias/") keeps its last quote.
     */
    private static function sinComillas(string $valor): string
    {
        return preg_match('/^(["\'])(.*)\1$/', $valor, $m) === 1 ? $m[2] : $valor;
    }
}
