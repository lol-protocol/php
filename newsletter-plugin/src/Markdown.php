<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Helpers para leer la estructura de un .md: secciones, listas numeradas, tablas y números de línea. */
final class Markdown
{
    /**
     * El texto de la sección `## <prefijo>…` hasta el siguiente `## ` (o el final).
     * Cadena vacía si no existe.
     */
    public static function seccion(string $texto, string $prefijo): string
    {
        $lineas = explode("\n", $texto);
        $dentro = false;
        $salida = [];
        foreach ($lineas as $linea) {
            if (str_starts_with($linea, '## ')) {
                if ($dentro) {
                    break;
                }
                $dentro = str_starts_with($linea, '## ' . $prefijo);
                continue;
            }
            if ($dentro) {
                $salida[] = $linea;
            }
        }
        return implode("\n", $salida);
    }

    /**
     * Los números de una lista `N. **título**` en orden de aparición.
     * @return list<int>
     */
    public static function itemsNumerados(string $texto): array
    {
        preg_match_all('/^(\d+)\. \*\*/m', $texto, $m);
        return array_map('intval', $m[1]);
    }

    /**
     * Las filas de una tabla cuya primera celda es un número (`| 12 | …`), con el texto de la fila.
     * @return array<int,string> número => fila completa
     */
    public static function filasNumeradas(string $texto): array
    {
        preg_match_all('/^\| (\d+) \|.*$/m', $texto, $m, PREG_SET_ORDER);
        $filas = [];
        foreach ($m as $coincidencia) {
            $filas[(int) $coincidencia[1]] = $coincidencia[0];
        }
        return $filas;
    }

    /**
     * Las celdas de una fila de tabla, sin los bordes.
     * @return list<string>
     */
    public static function celdas(string $fila): array
    {
        $fila = trim($fila);
        $fila = trim($fila, '|');
        return array_map('trim', explode('|', $fila));
    }

    /**
     * Los nombres entre comillas invertidas con forma de tabla (`sensitive_event`, `send_log`).
     * @return list<string>
     */
    public static function nombresDeTabla(string $texto): array
    {
        preg_match_all('/`([a-z]+(?:_[a-z]+)+|subscriptions)`/', $texto, $m);
        return array_values(array_unique($m[1]));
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

    /** ¿El texto cercano (hasta $margen bytes antes) nombra este fragmento? Sirve para distinguir a qué documento apunta una referencia. */
    public static function antesMenciona(string $texto, int $posicion, string $fragmento, int $margen = 80): bool
    {
        $desde = max(0, $posicion - $margen);
        return str_contains(substr($texto, $desde, $posicion - $desde), $fragmento);
    }
}
