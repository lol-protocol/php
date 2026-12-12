<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Support\Privacidad;

/**
 * The two reasons, besides a withdrawal or an exclusion, why a persona is hidden from a visitor: she may be alive, or
 * she is only in private colecciones. Both come back as SQL booleans (see Privacidad for the rules behind them).
 */
final class Presuncion
{
    public function __construct(private readonly string $umbral, private readonly bool $porFila)
    {
    }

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
        Sql::alias($q);

        return "COALESCE({$q}.viva, (("
            . $this->existePersona($q, 'dp', 'suceso_participantes',
                join: " JOIN sucesos {$q}_ds ON {$q}_ds.id = {$q}_dp.suceso_id",
                extra: "{$q}_dp.rol = '" . Privacidad::ROL_PRINCIPAL . "' AND {$q}_ds.tipo = 'defuncion'",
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
        Sql::alias($q);

        return '(' . $this->existePersona($q, 'mp', 'coleccion_personas')
            . ' AND ' . $this->existePersona($q, 'pp', 'coleccion_personas',
                join: " JOIN colecciones {$q}_pc ON {$q}_pc.id = {$q}_pp.coleccion_id",
                extra: "{$q}_pc.publica",
                negado: true,
            ) . ')';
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
