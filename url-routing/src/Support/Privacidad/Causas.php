<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Support\Datos\Identificador;

/**
 * Why a persona is hidden from a visitor, as SQL booleans: she may be alive, is only private, was withdrawn or has an active exclusion.
 *
 * Part of App\Support\Privacidad (see its docblock for the rules): it only holds the methods, and reads the
 * same $ocultaVivas, $umbral and $porFila of the class that uses it.
 */
trait Causas
{
    /**
     * SQL boolean: the persona aliased $q is presumed alive. Every inner alias
     * derives from $q, so it can sit anywhere in a query without clashing.
     *
     * Only her own death counts as one (she is its ROL_PRINCIPAL): a living
     * declarant at someone else's death used to read as dead, and so as safe to
     * show. Her birth is still the earliest of any birth she is in, her own or
     * a child's, on purpose: a parent with no birth of her own recorded is taken
     * to be no younger than her child, so she stays hidden while the child is.
     */
    public function sqlViva(string $q): string
    {
        Identificador::alias($q);

        return "COALESCE({$q}.viva, (("
            . $this->existePersona($q, 'dp', 'suceso_participantes',
                join: " JOIN sucesos {$q}_ds ON {$q}_ds.id = {$q}_dp.suceso_id",
                extra: "{$q}_dp.rol = '" . self::ROL_PRINCIPAL . "' AND {$q}_ds.tipo = 'defuncion'",
                negado: true,
            )
            . " AND (SELECT MIN({$q}_ns.fecha) FROM suceso_participantes {$q}_np JOIN sucesos {$q}_ns ON {$q}_ns.id = {$q}_np.suceso_id"
            . " WHERE {$q}_np.persona_id = {$q}.id AND {$q}_ns.tipo = 'nacimiento') > '{$this->umbral}'"
            . ') IS TRUE))';
    }

    /**
     * SQL boolean: the persona aliased $q is in some colección and in none that
     * is public. Same alias rule as sqlViva().
     */
    public function sqlPrivada(string $q): string
    {
        Identificador::alias($q);

        return '(' . $this->existePersona($q, 'mp', 'coleccion_personas')
            . ' AND ' . $this->existePersona($q, 'pp', 'coleccion_personas',
                join: " JOIN colecciones {$q}_pc ON {$q}_pc.id = {$q}_pp.coleccion_id",
                extra: "{$q}_pc.publica",
                negado: true,
            ) . ')';
    }

    /**
     * SQL boolean: the persona aliased $q is hidden from a visitor, whether she may be alive, is only
     * private, was withdrawn after a pedido de retiro (see sqlRetirada()), or has an active exclusion (see sqlExcluida()).
     */
    public function sqlOculta(string $q): string
    {
        return '(' . $this->sqlViva($q) . ' OR ' . $this->sqlPrivada($q) . ' OR ' . self::sqlRetirada($q) . ' OR ' . self::sqlExcluida($q) . ')';
    }

    /**
     * SQL boolean: the persona aliased $q has an active exclusion. Only 'activa' counts: the request is not
     * decided while it is pendiente, and a rechazada or revocada one no longer applies. It reads no other
     * column, so nothing about why she asked, or who did, can reach a query that uses it.
     */
    public static function sqlExcluida(string $q): string
    {
        Identificador::alias($q);

        return "EXISTS (SELECT 1 FROM exclusion {$q}_ex WHERE {$q}_ex.persona_id = {$q}.id AND {$q}_ex.estado = 'activa')";
    }

    /** SQL boolean: the persona aliased $q has a pedido de retiro that hides or withdraws her. */
    public static function sqlRetirada(string $q): string
    {
        Identificador::alias($q);

        return \App\Repositories\Genealogy\RetiroRepository::sqlRetirado('persona', "{$q}.id");
    }

    /**
     * SQL boolean: the persona aliased $q may be seen by this request, which is exactly `NOT oculta` of
     * personas(). For the owner nobody is hidden and it is a plain TRUE. It is meant to be asked of the
     * real table (personas q), to pick which rows a query returns before personas() masks them: a query
     * that asks it of the real table and then reads personas() for those rows cannot show more than
     * personas() allows, and it computes `oculta` for the rows it looks at instead of for the whole table.
     */
    public function sqlVisible(string $q): string
    {
        return $this->ocultaVivas ? 'NOT ' . $this->sqlOculta($q) : 'TRUE';
    }

    /**
     * `[NOT ]EXISTS (SELECT 1 FROM $tabla {$q}_$sufijo[$join] WHERE {$q}_$sufijo.persona_id = {$q}.id[ AND $extra])`
     * — the shape sqlViva()'s own-death check and both of sqlPrivada()'s checks repeat (or, in
     * porFila() mode, the same test as a one-row lookup). $join and $extra are written as given,
     * already built from constants here, never from a request.
     */
    private function existePersona(string $q, string $sufijo, string $tabla, string $join = '', string $extra = '', bool $negado = false): string
    {
        $alias = "{$q}_{$sufijo}";
        $condicion = "{$alias}.persona_id = {$q}.id" . ($extra === '' ? '' : " AND {$extra}");

        if ($this->porFila) {
            return "((SELECT 1 FROM {$tabla} {$alias}{$join} WHERE {$condicion} LIMIT 1) IS " . ($negado ? '' : 'NOT ') . 'NULL)';
        }

        return ($negado ? 'NOT ' : '') . "EXISTS (SELECT 1 FROM {$tabla} {$alias}{$join} WHERE {$condicion})";
    }
}
