<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

/** The files of the destination folder: what a copy is called, which ones there are, and how one takes its final name. */
final class Archivos
{
    /** What a copy is called: site, date and extension. */
    public const NOMBRE = '/^(?<sitio>[a-z0-9_]+)-(?<fecha>\d{4}-\d{2}-\d{2})\.(?:dump|sqlite)(?:\.age)?$/';

    /**
     * Every copy in the folder, by the date in its name (so what the file system says about modification times does not matter).
     *
     * @return list<array{nombre: string, sitio: string, fecha: string}>
     */
    public static function copias(string $destino): array
    {
        $copias = [];
        foreach (scandir($destino) ?: [] as $nombre) {
            if (preg_match(self::NOMBRE, $nombre, $m) === 1) {
                $copias[] = ['nombre' => $nombre, 'sitio' => $m['sitio'], 'fecha' => $m['fecha']];
            }
        }

        return $copias;
    }

    public static function prepararDestino(string $destino): void
    {
        if (!is_dir($destino) && !@mkdir($destino, 0700, true) && !is_dir($destino)) {
            throw new \RuntimeException("No se pudo crear la carpeta de copias {$destino}.");
        }
        if (!is_writable($destino)) {
            throw new \RuntimeException("No se puede escribir en la carpeta de copias {$destino}.");
        }
    }

    /** Deletes what a run that was killed left half done for this site («…parcial»): a copy that never took its name. */
    public static function limpiarParciales(string $destino, string $sitio): void
    {
        foreach (scandir($destino) ?: [] as $nombre) {
            if (preg_match('/^' . preg_quote($sitio, '/') . '-\d{4}-\d{2}-\d{2}\..*parcial$/', $nombre) === 1) {
                @unlink($destino . '/' . $nombre);
            }
        }
    }

    /** Renames the checked copy into place and leaves it readable by its owner only. */
    public static function cerrar(string $parcial, string $final): void
    {
        @chmod($parcial, 0600);
        if (!rename($parcial, $final)) {
            throw new \RuntimeException("No se pudo dejar la copia en {$final}.");
        }
    }
}
