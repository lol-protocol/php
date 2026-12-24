<?php

declare(strict_types=1);

namespace App\Repositories\Base;

use App\Repositories\Genealogy\RetiroRepository;

/**
 * The pieces of SQL every repository shares: pagination, placeholders, booleans and the filter of withdrawn rows (Busqueda has the text search).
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

    /**
     * How many rows $desde ("FROM … WHERE …") has. It is written whole, table included, so that the check on who reads
     * the real tables (PrivacidadSinAtajosTest) sees it.
     *
     * @param list<mixed> $valores
     */
    protected function contar(string $desde, array $valores = []): int
    {
        return (int)$this->db->fetchValue("SELECT COUNT(*) {$desde}", $valores);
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
}
