<?php

declare(strict_types=1);

namespace App\Repositories\Base;

use App\Repositories\Genealogy\RetiroRepository;

/**
 * The pieces of SQL every repository shares: pagination, text without accents, a LIKE pattern and the filter of withdrawn rows.
 *
 * Part of App\Repositories\Repository (its constants and state): it only holds the methods.
 */
trait Sql
{
    /**
     * SQL: " AND NOT …" leaving out the $tipo rows (id in $columna) withdrawn after a pedido de retiro,
     * for a visitor's search; '' for the owner, who still sees them (see RetiroRepository).
     */
    protected function sinRetiradas(string $tipo, string $columna): string
    {
        return $this->privacidad->ocultaVivas() ? ' AND NOT ' . RetiroRepository::sqlRetirado($tipo, $columna) : '';
    }

    /** The «?, ?, ?» of an `IN (…)` with $cuantos values. */
    protected static function interrogantes(int $cuantos): string
    {
        return implode(', ', array_fill(0, $cuantos, '?'));
    }

    /**
     * What turns $columna of a row into a real boolean, for array_map(): SQLite returns 0/1 where PostgreSQL returns one.
     *
     * @return \Closure(array<string, mixed>): array<string, mixed>
     */
    protected static function conBooleano(string $columna): \Closure
    {
        return static fn(array $fila): array => array_replace($fila, [$columna => (bool)$fila[$columna]]);
    }

    /**
     * LIMIT/OFFSET are interpolated rather than bound: some drivers type a
     * bound LIMIT as text. Casting to int here is what makes that safe.
     */
    protected static function page(int $limit, int $offset = 0): string
    {
        return ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
    }

    /**
     * SQL: $expresion lowercased and without accents (see ACENTOS), to search
     * with `sinAcentos(col) LIKE ? ESCAPE '!'` and patron(). TRANSLATE() is
     * PostgreSQL's; on SQLite, Database registers the same function. $expresion
     * comes from the repository's own code, never from a request.
     *
     * The combining marks go at the end of the "from" list with nothing to become: TRANSLATE() deletes the
     * characters of "from" that have no counterpart in "to", on both engines.
     *
     * TRANSLATE() is the expensive part: PostgreSQL walks the whole "from" list for every character of every
     * row it reads (4 µs a row with the 48 entries this had, 11 µs with today's 158). No entry of the list is
     * ASCII, so for a text that is all ASCII it changes nothing, and that is most of the rows: a text whose
     * length in bytes equals its length in characters is only lowercased (0.4 µs a row). Each entry added
     * to ACENTOS only costs the rows that have accents.
     */
    protected static function sinAcentos(string $expresion): string
    {
        $traducida = "TRANSLATE(LOWER({$expresion}), '" . implode('', array_keys(self::ACENTOS)) . self::MARCAS_COMBINANTES . "', '"
            . implode('', self::ACENTOS) . "')";

        return "(CASE WHEN octet_length({$expresion}) = length({$expresion}) THEN LOWER({$expresion}) ELSE {$traducida} END)";
    }

    /** SQL: whether $expresion contains the text bound as patron(), whatever its case and accents. */
    protected static function contiene(string $expresion): string
    {
        return self::sinAcentos($expresion) . self::LIKE_ESCAPED;
    }

    /**
     * Case- and accent-insensitive substring pattern for contiene(), that is
     * `sinAcentos(col) LIKE ? ESCAPE '!'` (see LIKE_ESCAPED). %, _ and the
     * escape char itself are escaped, so a user typing "%" searches for a
     * percent sign instead of matching every row.
     */
    protected static function patron(string $texto): string
    {
        $texto = mb_strtolower(strtr(trim($texto), self::ACENTOS + array_fill_keys(mb_str_split(self::MARCAS_COMBINANTES), '')));
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto) . '%';
    }
}
