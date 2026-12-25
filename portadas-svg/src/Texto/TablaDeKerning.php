<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

use PortadasSvg\Apoyo\ArchivoJson;
use PortadasSvg\Apoyo\Rutas;

/**
 * El kerning de las fuentes del proyecto, de `datos/tablas/kerning.json.gz` (ver `herramientas/kerning.py`): el ajuste de
 * cada par de letras, en milésimas de em, con la letra con acento reducida a su base cuando la fuente se ajusta igual.
 */
final class TablaDeKerning
{
    /** @var array<mixed>|null el contenido de la tabla, leído una sola vez para todas las caras */
    private static ?array $kerning = null;

    /**
     * El kerning de una cara, de datos/tablas/kerning.json.gz (ver herramientas/kerning.py). Sin ese archivo, o sin esa cara,
     * no hay ajuste.
     *
     */
    public static function de(string $familia, string $estilo, int $peso, int $unidades): ParesDeKerning
    {
        if (self::$kerning === null) {
            self::$kerning = ArchivoJson::leer(Rutas::tabla('kerning.json.gz'), 16, true) ?? [];
        }
        $datos = self::$kerning;
        $caras = ($datos['unidades'] ?? null) === $unidades && is_array($datos['caras'] ?? null) ? $datos['caras'] : [];
        $porFamilia = is_array($caras[$familia] ?? null) ? $caras[$familia] : [];
        $porEstilo = is_array($porFamilia[$estilo] ?? null) ? $porFamilia[$estilo] : [];
        $cara = $porEstilo[(string) $peso] ?? null;
        if (!is_array($cara)) {
            return new ParesDeKerning();
        }

        $texto = static function (mixed $tabla): array {
            $resultado = [];
            foreach (is_array($tabla) ? $tabla : [] as $clave => $valor) {
                if (is_string($valor)) {
                    $resultado[(string) $clave] = $valor;
                }
            }

            return $resultado;
        };
        $pares = [];
        foreach (is_array($cara['pares'] ?? null) ? $cara['pares'] : [] as $par => $ajuste) {
            if (is_int($ajuste)) {
                $pares[(string) $par] = $ajuste;
            }
        }

        return new ParesDeKerning($texto($cara['primero'] ?? null), $texto($cara['segundo'] ?? null), $pares);
    }
}
