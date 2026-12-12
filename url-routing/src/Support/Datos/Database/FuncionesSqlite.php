<?php

declare(strict_types=1);

namespace App\Support\Datos\Database;

/** The two PostgreSQL functions SQLite lacks that the shared SQL uses: TRANSLATE() and octet_length(). */
final class FuncionesSqlite
{
    /** octet_length($texto): how many bytes the text takes. */
    public static function bytes(?string $texto): ?int
    {
        return $texto === null ? null : strlen($texto);
    }

    /**
     * TRANSLATE($texto, $de, $a): each character of $de becomes the one at the same place in $a, and the
     * characters of $de that have none (when $de is longer) are deleted, as PostgreSQL does. A character
     * repeated in $de keeps its first meaning, also as in PostgreSQL.
     *
     * SQLite calls this once per row a search reads, always with the same two strings, so the map is built
     * once and reused: building it (array_combine of two mb_str_split) used to cost nine times the translation.
     */
    public static function traducir(?string $texto, string $de, string $a): ?string
    {
        static $de0 = null, $a0 = null, $mapa = [];

        if ($texto === null) {
            return null;
        }

        if ($de !== $de0 || $a !== $a0) {
            $nuevos = mb_str_split($a);
            $mapa = [];
            foreach (mb_str_split($de) as $i => $caracter) {
                $mapa[$caracter] ??= $nuevos[$i] ?? '';
            }
            [$de0, $a0] = [$de, $a];
        }

        return $mapa === [] ? $texto : strtr($texto, $mapa);
    }
}
