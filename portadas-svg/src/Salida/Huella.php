<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Texto\Fuentes;

/**
 * La huella de un libro: un resumen de todo lo que decide cómo sale, que se guarda junto a sus piezas (`.huella`) para
 * saber, con `--incremental`, si hace falta volver a escribirlo.
 */
final class Huella
{
    /** Archivo oculto de cada libro con la huella de lo que se escribió. */
    public const ARCHIVO = '.huella';

    private static ?string $version = null;

    /**
     * Una huella de sus datos, las imágenes que usa, el modo (fuente o trazos), las fuentes extra y el código y los datos
     * del propio generador.
     *
     * @param list<string> $ocultas archivos de pieza que no se escriben (los apagados por interruptor)
     */
    public static function de(Libro $libro, bool $textoATrazos, array $ocultas = []): string
    {
        $externos = implode(',', array_map(static fn (string $ruta): string => is_file($ruta) ? (string) md5_file($ruta) : 'falta', $libro->archivosExternos()));
        $base = serialize($libro) . $externos . ($textoATrazos ? 'trazos' : 'fuente') . Fuentes::huellaExtras() . self::versionDelCodigo();
        // Sin piezas ocultas, la huella es la de siempre: las carpetas ya escritas siguen valiendo.
        if ($ocultas !== []) {
            $base .= '|ocultas:' . implode(',', $ocultas);
        }

        return md5($base);
    }

    /**
     * Si la carpeta del libro ya tiene todas sus piezas (menos las ocultas) y fueron escritas con esta misma huella.
     *
     * @param list<string> $ocultas
     */
    public static function vigente(Libro $libro, string $directorio, bool $textoATrazos, array $ocultas = []): bool
    {
        if (Archivos::leerONulo("$directorio/" . self::ARCHIVO) !== self::de($libro, $textoATrazos, $ocultas)) {
            return false;
        }
        foreach ([...array_keys(Generador::piezas($libro)), Generador::RESUMEN] as $archivo) {
            if (!in_array($archivo, $ocultas, true) && !is_file("$directorio/$archivo")) {
                return false;
            }
        }

        return true;
    }

    /** Una huella del código, los datos y las fuentes del generador: si cambian, los libros hay que volver a escribirlos. */
    private static function versionDelCodigo(): string
    {
        if (self::$version === null) {
            $partes = [];
            foreach (['src', 'datos', 'fuentes'] as $carpeta) {
                $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(Rutas::raiz() . "/$carpeta", \FilesystemIterator::SKIP_DOTS));
                foreach ($iterador as $archivo) {
                    if ($archivo instanceof \SplFileInfo && $archivo->isFile() && !str_contains($archivo->getPathname(), '/datos/extra/')) {
                        $partes[$archivo->getPathname()] = md5_file($archivo->getPathname());
                    }
                }
            }
            ksort($partes);
            self::$version = md5(implode('|', $partes));
        }

        return self::$version;
    }
}
