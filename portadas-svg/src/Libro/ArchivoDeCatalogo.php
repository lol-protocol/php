<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

use PortadasSvg\Apoyo\Rutas;

/** Un catálogo de `datos/catalogos/` en disco: se lee y se comprueba fila por fila. */
final class ArchivoDeCatalogo
{
    /** @return list<array{slug: string, nombre: string, familia?: string, tono?: int}> */
    public static function filas(string $nombre): array
    {
        $ruta = Rutas::catalogo($nombre);
        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new \RuntimeException("No se pudo leer datos/catalogos/$nombre.json.");
        }
        $filas = json_decode($contenido, true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($filas) || $filas === [] || !array_is_list($filas)) {
            throw new \RuntimeException("datos/catalogos/$nombre.json debe ser una lista con algún elemento.");
        }

        $resultado = [];
        $vistos = [];
        foreach ($filas as $fila) {
            if (!is_array($fila) || !is_string($fila['slug'] ?? null) || !is_string($fila['nombre'] ?? null)
                || !preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $fila['slug']) || isset($vistos[$fila['slug']])) {
                throw new \RuntimeException("datos/catalogos/$nombre.json: cada elemento necesita un 'slug' único (a-z, cifras y guiones) y un 'nombre'.");
            }
            $vistos[$fila['slug']] = true;
            $tono = $fila['tono'] ?? null;
            if ($tono !== null && (!is_int($tono) || $tono < 0 || $tono > 360)) {
                throw new \RuntimeException("datos/catalogos/$nombre.json: el tono de '{$fila['slug']}' debe ser un entero de 0 a 360.");
            }
            $resultado[] = ['slug' => $fila['slug'], 'nombre' => $fila['nombre']]
                + (is_string($fila['familia'] ?? null) ? ['familia' => $fila['familia']] : [])
                + ($tono === null ? [] : ['tono' => $tono]);
        }

        return $resultado;
    }
}
