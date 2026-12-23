<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Support\Datos\Identificador;

/**
 * Hidden or visible, as SQL booleans: every cause together (alive, private, withdrawn, excluded) and its negation.
 *
 * A persona is excluded when she, a direct relative if she has died, or her apoderado asked not to be connected or
 * shown and the request is 'activa'; a pending, a rejected and a revoked exclusion hide nobody.
 *
 * Part of App\Support\Privacidad (see its docblock for the rules): it only holds the methods, and reads the
 * same $ocultaVivas of the class that uses it.
 */
trait Ocultas
{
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
}
