<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Support\Datos\Identificador;

/**
 * Why a persona is hidden from a visitor, as SQL booleans: she may be alive, died recently or is only private (Ocultas adds the rest).
 *
 * Part of App\Support\Privacidad (see its docblock for the rules): it only holds the methods, and reads the
 * same $ocultaVivas, $umbral, $umbralDefuncion and $porFila of the class that uses it.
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
            . ' AND ' . $this->sqlNacioHacePoco($q) . ') IS TRUE))';
    }

    /**
     * SQL boolean: the persona aliased $q died less than ANIOS_DEFUNCION years ago, by the latest of her own deaths with
     * a date (two that disagree hide her until the later one is old enough). With no such date it is not known when, so
     * she counts as recent if she was born recently enough. It says nothing of whether she is dead: a persona who may be
     * alive is hidden by sqlViva() anyway. Same alias rule as sqlViva().
     */
    public function sqlReciente(string $q): string
    {
        Identificador::alias($q);

        return "COALESCE((SELECT MAX({$q}_rs.fecha) FROM suceso_participantes {$q}_rp JOIN sucesos {$q}_rs ON {$q}_rs.id = {$q}_rp.suceso_id"
            . " WHERE {$q}_rp.persona_id = {$q}.id AND {$q}_rp.rol = '" . self::ROL_PRINCIPAL . "' AND {$q}_rs.tipo = 'defuncion')"
            . " > '{$this->umbralDefuncion}', " . $this->sqlNacioHacePoco($q) . ', FALSE)';
    }

    /** SQL boolean, or NULL with no date: the earliest birth the persona aliased $q is in is less than ANIOS_VIVA years old. */
    private function sqlNacioHacePoco(string $q): string
    {
        return "(SELECT MIN({$q}_ns.fecha) FROM suceso_participantes {$q}_np JOIN sucesos {$q}_ns ON {$q}_ns.id = {$q}_np.suceso_id"
            . " WHERE {$q}_np.persona_id = {$q}.id AND {$q}_ns.tipo = 'nacimiento') > '{$this->umbral}'";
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
     * `[NOT ]EXISTS (SELECT 1 FROM $tabla {$q}_$sufijo[$join] WHERE {$q}_$sufijo.persona_id = {$q}.id[ AND $extra])`
     * — the shape sqlViva()'s own-death check and both of sqlPrivada()'s checks repeat. $join and $extra are
     * written as given, already built from constants here, never from a request.
     *
     * In porFila() mode it is the same test as a one-row lookup, `(SELECT 1 ... LIMIT 1) IS NOT NULL`: PostgreSQL
     * turns an EXISTS into a hash of the whole table behind it, built every time the query runs, which pays off when
     * thousands of personas are checked and costs the size of the table when only a page of them is (a search for the
     * first 50). SQLite runs both forms the same way and both answer exactly the same: only the cost differs, so only
     * the queries that check few personas should ask for it.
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
