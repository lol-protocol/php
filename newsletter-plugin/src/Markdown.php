<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Helpers para leer el texto de un .md: secciones, listas numeradas, coincidencias y números de línea. */
final class Markdown
{
    /**
     * El texto de la sección `## <prefijo>…` hasta el siguiente `## ` (o el final).
     * Cadena vacía si no existe.
     */
    public static function seccion(string $texto, string $prefijo): string
    {
        $dentro = false;
        $salida = [];
        foreach (self::lineas($texto) as $linea) {
            if (str_starts_with($linea, '## ')) {
                if ($dentro) {
                    break;
                }
                $dentro = str_starts_with($linea, '## ' . $prefijo);
            } elseif ($dentro) {
                $salida[] = $linea;
            }
        }
        return implode("\n", $salida);
    }

    /**
     * Las líneas del texto, numeradas desde 1.
     * @return array<int,string> número de línea => línea
     */
    public static function lineas(string $texto): array
    {
        return array_combine(range(1, substr_count($texto, "\n") + 1), explode("\n", $texto));
    }

    /**
     * Los números de una lista `N. **título**` en orden de aparición.
     * @return list<int>
     */
    public static function itemsNumerados(string $texto): array
    {
        return array_map(static fn (array $c): int => (int) $c[0], self::coincidencias('/^(\d+)\. \*\*/m', $texto, 1));
    }

    /**
     * Cada coincidencia de un patrón (o de uno de sus grupos) con su posición de byte.
     * @return list<array{string,int}> [texto, posición]
     */
    public static function coincidencias(string $patron, string $texto, int $grupo = 0): array
    {
        if (!preg_match_all($patron, $texto, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }
        return array_map(static fn (array $c): array => [$c[$grupo][0], $c[$grupo][1]], $m);
    }

    /** Número de línea (desde 1) de una posición de byte. */
    public static function lineaDe(string $texto, int $posicion): int
    {
        return substr_count(substr($texto, 0, $posicion), "\n") + 1;
    }

    /** ¿El texto cercano (hasta $margen bytes antes) nombra este fragmento? Distingue a qué documento apunta una referencia. */
    public static function antesMenciona(string $texto, int $posicion, string $fragmento, int $margen = 80): bool
    {
        $desde = max(0, $posicion - $margen);
        return str_contains(substr($texto, $desde, $posicion - $desde), $fragmento);
    }
}
