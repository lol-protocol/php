<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Piezas de Markdown que repite el listado de funciones: tablas de clave y significado, refs en código y barras escapadas. */
final class TablasMarkdown
{
    /** @param array<string, string> $filas clave => significado */
    public static function tabla(string $titulo, string $columna, array $filas): string
    {
        $o = "## $titulo\n\n| $columna | Significado |\n|---|---|\n";
        foreach ($filas as $clave => $texto) {
            $o .= "| `$clave` | " . self::escapar($texto) . " |\n";
        }
        return $o . "\n";
    }

    /** @param list<string> $refs */
    public static function refs(array $refs): string
    {
        return implode(', ', array_map(static fn (string $d): string => "`$d`", $refs));
    }

    public static function escapar(string $texto): string
    {
        return str_replace('|', '\|', $texto);
    }
}
