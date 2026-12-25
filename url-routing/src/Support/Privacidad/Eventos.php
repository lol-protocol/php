<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Support\Datos\Identificador;

/**
 * What a persona's summary shows of her own birth and death, and how a date is cut down to its year.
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
     * shows her own birth and death and never one she merely took part in. The
     * date is only its year for a visitor (see sqlFecha()), and if the event has a
     * hidden participant (see sucesos()) the place comes back as NULL. Wrap it in siVisible(): a persona
     * who is herself hidden gets NULL.
     */
    public function sqlEventoDe(string $alias, string $tipo, string $campo): string
    {
        Identificador::alias($alias);
        Identificador::palabra($tipo, 'tipo de suceso');
        [$valor, $unir] = match ($campo) {
            'fecha' => [$this->sqlFecha('s.fecha'), ''],
            'lugar_ruta' => [$this->soloSiVisible('s', 's.lugar_ruta'), ''],
            'lugar_nombre' => [$this->soloSiVisible('s', 'l.nombre'), ' LEFT JOIN lugares l ON l.ruta = s.lugar_ruta'],
            default => throw new \InvalidArgumentException("Campo de suceso inválido: {$campo}"),
        };

        return "SELECT {$valor} FROM sucesos s JOIN suceso_participantes sp ON sp.suceso_id = s.id{$unir}"
            . " WHERE sp.persona_id = {$alias}.id AND sp.rol = '" . self::ROL_PRINCIPAL . "' AND s.tipo = '{$tipo}'"
            . ' ORDER BY s.fecha LIMIT 1';
    }

    /**
     * The date $columna, a column the query already reads, as this request may see it: whole for the owner, only its
     * year (as text) for a visitor. The day and the month say little of an ancestor and much to whoever wants to
     * pass for a relative. Order by the column itself, not by this.
     */
    public function sqlFecha(string $columna): string
    {
        Identificador::columna($columna);

        return $this->ocultaVivas ? "SUBSTR(CAST({$columna} AS TEXT), 1, 4)" : $columna;
    }

    /** $expresion when the event aliased $q may be seen, NULL when a hidden participant hides it. */
    private function soloSiVisible(string $q, string $expresion): string
    {
        return $this->ocultaVivas
            ? 'CASE WHEN ' . $this->sqlSucesoVisible($q) . " THEN {$expresion} END"
            : $expresion;
    }
}
