<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

use App\Support\Nucleo\Tiempo;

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

    /**
     * Deletes the copies of $sitio dated more than $dias days ago, by the date in the name.
     *
     * @return list<string> the names that were deleted
     */
    public static function rotar(string $destino, string $sitio, int $dias): array
    {
        $limite = Tiempo::dia(Tiempo::haceDias($dias));
        $borrados = [];
        foreach (self::copias($destino) as $copia) {
            if ($copia['sitio'] === $sitio && $copia['fecha'] < $limite && @unlink($destino . '/' . $copia['nombre'])) {
                $borrados[] = $copia['nombre'];
            }
        }

        return $borrados;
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

    /**
     * Makes the copy $final without a half-done one ever having that name: $hacer writes and checks «….parcial», which
     * takes the name when it returns and is deleted when it throws.
     *
     * @param callable(string): void $hacer
     */
    public static function conParcial(string $final, callable $hacer): void
    {
        $parcial = $final . '.parcial';
        @unlink($parcial);
        try {
            $hacer($parcial);
            self::cerrar($parcial, $final);
        } catch (\RuntimeException $e) {
            @unlink($parcial);
            throw $e;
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
