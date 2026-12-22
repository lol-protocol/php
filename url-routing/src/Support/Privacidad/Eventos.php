<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Support\Datos\Identificador;

/**
 * What a persona's summary shows of her own birth and death, and how a visible persona's event is cut down to its year.
 *
 * Part of App\Support\Privacidad (see its docblock for the rules): it only holds the methods, and reads the
 * same $ocultaVivas, $umbral and $porFila of the class that uses it.
 */
trait Eventos
{
    /**
     * $expresion (a scalar subquery about the persona aliased $alias, built on
     * personas()) when it may be seen, NULL when the persona is hidden.
     */
    public function siVisible(string $expresion, string $alias = 'p'): string
    {
        Identificador::alias($alias);

        return $this->ocultaVivas
            ? "CASE WHEN {$alias}.oculta THEN NULL ELSE ({$expresion}) END"
            : "({$expresion})";
    }

    /**
     * Scalar subquery: $campo of the earliest $tipo event ('nacimiento',
     * 'defuncion') of the persona aliased $alias. $campo is 'fecha',
     * 'lugar_ruta' or 'lugar_nombre' (the place's name).
     *
     * Only an event she is the ROL_PRINCIPAL of counts, so a persona's summary
     * shows her own birth and death and never one she merely took part in. If
     * the event has a hidden participant (see sucesos()) the date comes back as
     * its year alone and the place as NULL. Wrap it in siVisible(): a persona
     * who is herself hidden gets NULL.
     */
    public function sqlEventoDe(string $alias, string $tipo, string $campo): string
    {
        Identificador::alias($alias);
        Identificador::palabra($tipo, 'tipo de suceso');
        [$valor, $unir] = match ($campo) {
            'fecha' => [$this->fechaVisible('s'), ''],
            'lugar_ruta' => [$this->soloSiVisible('s', 's.lugar_ruta'), ''],
            'lugar_nombre' => [$this->soloSiVisible('s', 'l.nombre'), ' LEFT JOIN lugares l ON l.ruta = s.lugar_ruta'],
            default => throw new \InvalidArgumentException("Campo de suceso inválido: {$campo}"),
        };

        return "SELECT {$valor} FROM sucesos s JOIN suceso_participantes sp ON sp.suceso_id = s.id{$unir}"
            . " WHERE sp.persona_id = {$alias}.id AND sp.rol = '" . self::ROL_PRINCIPAL . "' AND s.tipo = '{$tipo}'"
            . ' ORDER BY s.fecha LIMIT 1';
    }

    /**
     * The date of the event aliased $q: whole when the event may be seen, only
     * its year (as text) when a hidden participant hides it. Cast to text on
     * both sides so PostgreSQL, which will not mix a date and a text in one
     * CASE, and SQLite agree.
     */
    private function fechaVisible(string $q): string
    {
        if (!$this->ocultaVivas) {
            return "{$q}.fecha";
        }

        return 'CASE WHEN ' . $this->sqlSucesoVisible($q) . " THEN CAST({$q}.fecha AS TEXT)"
            . " ELSE SUBSTR(CAST({$q}.fecha AS TEXT), 1, 4) END";
    }

    /** $expresion when the event aliased $q may be seen, NULL when a hidden participant hides it. */
    private function soloSiVisible(string $q, string $expresion): string
    {
        return $this->ocultaVivas
            ? 'CASE WHEN ' . $this->sqlSucesoVisible($q) . " THEN {$expresion} END"
            : $expresion;
    }
}
