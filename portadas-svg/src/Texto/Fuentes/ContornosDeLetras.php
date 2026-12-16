<?php

declare(strict_types=1);

namespace PortadasSvg\Texto\Fuentes;

use PortadasSvg\Apoyo\Rutas;

/**
 * El contorno de cada letra de las fuentes del proyecto, para escribir el texto a trazos en lugar de con la fuente
 * (`fuentes/contornos/*.json.gz`). Cada archivo se lee una sola vez.
 */
final class ContornosDeLetras
{
    /** @var array<string, array<int, array{int, string}>> */
    private static array $leidos = [];

    /**
     * El contorno de una letra: su avance y su trazado SVG, en milésimas de em y con la línea base en y = 0 (el trazado es
     * '' para un espacio). Null si la cara no tiene esa letra.
     *
     * @return array{int, string}|null
     */
    public static function de(string $familia, string $estilo, int $peso, int $codigo): ?array
    {
        foreach (IndiceDeFuentes::trozosDe($familia, $estilo, $peso) as $trozo) {
            if (IndiceDeFuentes::cubreAlguna($trozo['rangos'], [$codigo])) {
                return self::letrasDe($trozo['archivo'])[$codigo] ?? null;
            }
        }

        return null;
    }

    /** @return array<int, array{int, string}> */
    private static function letrasDe(string $archivo): array
    {
        if (isset(self::$leidos[$archivo])) {
            return self::$leidos[$archivo];
        }
        $ruta = Rutas::contornos($archivo);
        $comprimido = file_get_contents($ruta);
        $contenido = $comprimido === false ? false : gzdecode($comprimido);
        $datos = $contenido === false ? null : json_decode($contenido, true, 4);
        if (!is_array($datos)) {
            throw new \RuntimeException("No se pudo leer $ruta. Se genera con herramientas/preparar-fuentes.py.");
        }
        $letras = [];
        foreach ($datos as $clave => $letra) {
            if (is_array($letra) && is_int($letra[0] ?? null) && is_string($letra[1] ?? null)) {
                $letras[(int) $clave] = [$letra[0], $letra[1]];
            }
        }

        return self::$leidos[$archivo] = $letras;
    }
}
