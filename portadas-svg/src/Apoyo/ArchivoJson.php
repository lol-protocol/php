<?php

declare(strict_types=1);

namespace PortadasSvg\Apoyo;

/** Lectura de los archivos JSON de datos (tablas, catálogos, contornos): quien llama decide qué error dar si no se puede leer. */
final class ArchivoJson
{
    /**
     * El objeto o la lista que trae el archivo, o null si no existe, no se puede leer, está roto o trae un valor suelto.
     *
     * @param positive-int $profundidad cuántos niveles de anidación admite
     * @param bool $comprimido si está comprimido con gzip (`.json.gz`)
     * @return array<mixed>|null
     */
    public static function leer(string $ruta, int $profundidad, bool $comprimido = false): ?array
    {
        $contenido = Archivos::leerONulo($ruta);
        if ($contenido !== null && $comprimido) {
            $contenido = @gzdecode($contenido) ?: null;
        }
        $datos = $contenido === null ? null : json_decode($contenido, true, $profundidad);

        return is_array($datos) ? $datos : null;
    }
}
