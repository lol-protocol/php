<?php

declare(strict_types=1);

namespace App\Support\Datos\Database;

/** The two PostgreSQL functions SQLite lacks that the shared SQL uses: TRANSLATE() and octet_length(). */
final class FuncionesSqlite
{
    /**
     * Registers a PHP function in a SQLite connection. PHP 8.5 deprecated PDO::sqliteCreateFunction() in favour of
     * Pdo\Sqlite::createFunction(), which only exists (and is what PDO::connect() returns) from PHP 8.4: so the new
     * method when the connection is a Pdo\Sqlite, and the old one before that.
     */
    public static function registrar(\PDO $pdo, string $nombre, callable $funcion, int $argumentos, bool $determinista = false): void
    {
        if (class_exists(\Pdo\Sqlite::class) && $pdo instanceof \Pdo\Sqlite) {
            $pdo->createFunction($nombre, $funcion, $argumentos, $determinista ? \Pdo\Sqlite::DETERMINISTIC : 0);
            return;
        }
        $pdo->sqliteCreateFunction($nombre, $funcion, $argumentos, $determinista ? \PDO::SQLITE_DETERMINISTIC : 0);
    }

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
        static $deAnterior = null, $aAnterior = null, $mapa = [];

        if ($texto === null) {
            return null;
        }

        if ($de !== $deAnterior || $a !== $aAnterior) {
            $nuevos = mb_str_split($a);
            $mapa = [];
            foreach (mb_str_split($de) as $i => $caracter) {
                $mapa[$caracter] ??= $nuevos[$i] ?? '';
            }
            [$deAnterior, $aAnterior] = [$de, $a];
        }

        return $mapa === [] ? $texto : strtr($texto, $mapa);
    }
}
