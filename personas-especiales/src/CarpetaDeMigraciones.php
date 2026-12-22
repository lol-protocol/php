<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use InvalidArgumentException;

/**
 * La carpeta de migraciones: sus archivos NNN_nombre.sql en orden, su contenido y la suma con que se anotan. No
 * toca la base: lo que aplica y lo que recuerda es del Migrador.
 *
 * @internal
 */
final class CarpetaDeMigraciones
{
    public function __construct(private string $ruta)
    {
    }

    public function leer(string $ruta): string
    {
        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new InvalidArgumentException("No se pudo leer {$ruta}.");
        }

        return $contenido;
    }

    /** SHA-256 del contenido, sin que importe si el archivo salió de un sistema con fines de línea de Windows. */
    public static function suma(string $contenido): string
    {
        return hash('sha256', str_replace("\r\n", "\n", $contenido));
    }

    /**
     * Los archivos de la carpeta, por nombre y en orden. Un nombre que no sea NNN_algo.sql es un error:
     * una migración con un nombre raro se saltaría el orden sin avisar.
     *
     * @return array<string, string>
     */
    public function archivos(): array
    {
        $rutas = glob(rtrim($this->ruta, '/') . '/*.sql');
        if ($rutas === false) {
            return [];
        }
        sort($rutas, SORT_STRING);
        $archivos = [];
        foreach ($rutas as $ruta) {
            $nombre = basename($ruta);
            if (preg_match('/^\d{3}_[a-z0-9_]+\.sql$/', $nombre) !== 1) {
                throw new InvalidArgumentException("Nombre de migración inválido: {$nombre} (debe ser NNN_nombre.sql).");
            }
            $archivos[$nombre] = $ruta;
        }

        return $archivos;
    }
}
