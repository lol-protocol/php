<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lectura;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Libro\Campos;

/** El JSON de un libro en disco: se lee, se comprueba que sea un objeto y se resuelven las rutas de sus imágenes. */
final class ArchivoDeLibro
{
    /**
     * Los datos de un libro leídos de su JSON, con las rutas de `imagen` y `logo` ya resueltas.
     *
     * @return array<string, mixed>
     */
    public static function datos(string $ruta): array
    {
        $contenido = Archivos::leerONulo($ruta) ?? throw new \InvalidArgumentException("$ruta: no existe o no se puede leer.");
        try {
            $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new \InvalidArgumentException("$ruta: el JSON no es válido (" . $error->getMessage() . '). Revisa comas, comillas y llaves.');
        }
        // Un objeto vacío ({}) también sale como [], así que solo se rechazan las listas con algo dentro.
        if (!is_array($datos) || ($datos !== [] && array_is_list($datos))) {
            throw new \InvalidArgumentException("$ruta: el JSON debe ser un objeto con los datos del libro, no una lista ni un valor suelto.");
        }

        return self::rutasDesde(dirname($ruta), Campos::conClavesDeTexto($datos));
    }

    /**
     * Las rutas de `imagen` y `logo` se escriben respecto a la carpeta del archivo del libro (o de la lista): aquí se
     * convierten en rutas que valen desde cualquier carpeta.
     *
     * @param array<string, mixed> $datos
     * @return array<string, mixed>
     */
    public static function rutasDesde(string $carpeta, array $datos): array
    {
        foreach (['imagen', 'logo'] as $campo) {
            if (isset($datos[$campo]) && is_string($datos[$campo]) && trim($datos[$campo]) !== '' && !str_starts_with(trim($datos[$campo]), '/')) {
                $datos[$campo] = $carpeta . '/' . trim($datos[$campo]);
            }
        }

        return $datos;
    }
}
