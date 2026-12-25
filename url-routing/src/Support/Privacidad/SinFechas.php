<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Support\Datos\Identificador;

/**
 * Hidden for want of dates: nothing says that she lived long enough ago.
 *
 * Part of App\Support\Privacidad (see its docblock for the rules): it only holds the methods, and reads the
 * same $umbral and $porFila of the class that uses it.
 */
trait SinFechas
{
    /**
     * SQL boolean: nothing dates the persona aliased $q, so she may be alive. What dates her is a birth she is in (as
     * sqlViva() reads it) or her own death, which the other causes judge, or anything ANIOS_VIVA years old: an event
     * she took part in, whatever her role, or one of a descendant's, who cannot be older than she is. personas.viva =
     * FALSE is not enough: it does not say when she died. Same alias rule as sqlViva().
     */
    public function sqlSinFechas(string $q): string
    {
        Identificador::alias($q);

        return '(' . $this->existePersona($q, 'fp', 'suceso_participantes',
            join: " JOIN sucesos {$q}_fs ON {$q}_fs.id = {$q}_fp.suceso_id",
            extra: "({$q}_fs.fecha <= '{$this->umbral}' OR ({$q}_fs.fecha IS NOT NULL AND ({$q}_fs.tipo = 'nacimiento'"
                . " OR ({$q}_fs.tipo = 'defuncion' AND {$q}_fp.rol = '" . self::ROL_PRINCIPAL . "'))))",
            negado: true,
        ) . ' AND NOT ' . $this->sqlDescendienteAntiguo($q) . ')';
    }

    /**
     * SQL boolean: a descendant of the persona aliased $q, however far, is in an event ANIOS_VIVA years old. It goes
     * down only through people with no birth date: whoever is born from a dated one is younger still. UNION, not
     * UNION ALL, so that a loop in the data ends.
     */
    private function sqlDescendienteAntiguo(string $q): string
    {
        $sucesos = static fn(string $persona, string $a): string => "suceso_participantes {$q}_{$a}p"
            . " JOIN sucesos {$q}_{$a}s ON {$q}_{$a}s.id = {$q}_{$a}p.suceso_id WHERE {$q}_{$a}p.persona_id = {$persona}";

        return "EXISTS (WITH RECURSIVE {$q}_d (id) AS (SELECT {$q}.id UNION SELECT {$q}_h.id FROM {$q}_d"
            . " JOIN personas {$q}_h ON {$q}_h.padre_id = {$q}_d.id OR {$q}_h.madre_id = {$q}_d.id"
            . ' WHERE NOT EXISTS (SELECT 1 FROM ' . $sucesos("{$q}_d.id", 'n') . " AND {$q}_ns.tipo = 'nacimiento' AND {$q}_ns.fecha IS NOT NULL))"
            . " SELECT 1 FROM {$q}_d WHERE EXISTS (SELECT 1 FROM " . $sucesos("{$q}_d.id", 'a') . " AND {$q}_as.fecha <= '{$this->umbral}'))";
    }
}
