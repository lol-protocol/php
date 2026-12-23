<?php

declare(strict_types=1);

namespace PortadasSvg\Apoyo;

/** Operaciones de archivos del generador, del CLI y de las pruebas: todas dicen en español qué falló. */
final class Archivos
{
    /** Borra una carpeta con todo lo que tiene dentro. */
    public static function borrarCarpeta(string $carpeta): void
    {
        foreach (scandir($carpeta) ?: [] as $nombre) {
            if ($nombre === '.' || $nombre === '..') {
                continue;
            }
            $ruta = "$carpeta/$nombre";
            if (is_dir($ruta) && !is_link($ruta)) {
                self::borrarCarpeta($ruta);
            } else {
                unlink($ruta);
            }
        }
        rmdir($carpeta);
    }

    /**
     * Crea la carpeta (y las que falten) o lanza una excepción con un mensaje en español. El `@` es a propósito:
     * el aviso de PHP diría lo mismo y saldría además del error, con la ruta en inglés.
     */
    public static function crearCarpeta(string $carpeta): void
    {
        if (!is_dir($carpeta) && !@mkdir($carpeta, 0777, true) && !is_dir($carpeta)) {
            throw new \RuntimeException("No se pudo crear la carpeta $carpeta.");
        }
    }

    /** Borra el archivo si existe, o lanza una excepción. */
    public static function borrar(string $ruta): void
    {
        if (is_file($ruta) && !@unlink($ruta)) {
            throw new \RuntimeException("No se pudo borrar $ruta.");
        }
    }

    /** Escribe el archivo o lanza una excepción: un archivo que no se pudo escribir no puede pasar por escrito. */
    public static function guardar(string $ruta, string $contenido): void
    {
        if (@file_put_contents($ruta, $contenido) === false) {
            throw new \RuntimeException("No se pudo escribir $ruta.");
        }
    }

    /** El contenido del archivo, o null si no existe o no se puede leer. */
    public static function leerONulo(string $ruta): ?string
    {
        $contenido = is_file($ruta) ? @file_get_contents($ruta) : false;

        return $contenido === false ? null : $contenido;
    }
}
