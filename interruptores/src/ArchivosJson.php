<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/**
 * Leer y escribir JSON en los archivos de var/ y en los de configuración: la parte de Archivos que no toca el disco más
 * que para leer. Es de Archivos (usa sus constantes), que solo la trae por el trait: la API no cambia.
 */
trait ArchivosJson
{
    /**
     * Lee un archivo JSON cuya raíz es un arreglo. Si no existe, devuelve [] (todavía no se escribió nada).
     *
     * @param string $que lo que contiene, para el mensaje de error («usuarios», «cambios programados»…)
     * @return array<mixed>
     * @throws \RuntimeException si el archivo existe pero no es un JSON válido de ese tipo
     */
    public static function leerJson(string $ruta, string $que): array
    {
        if (!is_file($ruta)) {
            return [];
        }
        $datos = json_decode((string) file_get_contents($ruta), true);
        if (!is_array($datos)) {
            throw new \RuntimeException("El archivo de {$que} está dañado: {$ruta}");
        }
        return $datos;
    }

    /**
     * Lee un archivo de configuración que tiene que existir (el catálogo, las escenas) y lo decodifica.
     *
     * @param string $que lo que es, con su artículo, para el mensaje de error («el catálogo», «las escenas»)
     * @throws \RuntimeException si no se puede leer
     * @throws \JsonException si no es JSON
     */
    public static function leerJsonExigido(string $ruta, string $que): mixed
    {
        $crudo = @file_get_contents($ruta);
        if ($crudo === false) {
            throw new \RuntimeException("No se puede leer {$que}: {$ruta}");
        }
        return json_decode($crudo, true, 512, JSON_THROW_ON_ERROR);
    }

    /** JSON legible y con el último salto de línea, listo para escribirAtomico(). */
    public static function aJson(mixed $datos): string
    {
        return json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    }
}
