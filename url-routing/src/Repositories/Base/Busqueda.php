<?php

declare(strict_types=1);

namespace App\Repositories\Base;

/**
 * Searching a text whatever its case and accents: the column, the pattern and the query that puts them together.
 *
 * Part of App\Repositories\Repository (its constants and state): it only holds the methods.
 */
trait Busqueda
{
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
     * A page of the rows of $select whose $columna contains $texto: the query behind every search.
     *
     * @param string $select "SELECT … FROM …", with no WHERE
     * @param string $y more conditions (" AND …"), or ''
     * @return list<array<string, mixed>>
     */
    protected function filasQueContienen(string $select, string $columna, string $texto, string $y, string $orden, int $limit, int $offset): array
    {
        return $this->db->fetchAll(
            "{$select} WHERE " . self::contiene($columna) . "{$y} ORDER BY {$orden}" . self::page($limit, $offset),
            [self::patron($texto)]
        );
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
