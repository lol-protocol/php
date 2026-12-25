<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Support\Datos\Identificador;

/**
 * sucesos and registros without what is hidden: the events with a hidden participant and the records that document one.
 *
 * Part of App\Support\Privacidad (see its docblock for the rules): it only holds the methods, and reads the
 * same $ocultaVivas of the class that uses it.
 */
trait VistasDeSucesos
{
    /** sucesos, without any event that has a hidden participant and with no description nobody has read (see Textos). */
    public function sucesos(): string
    {
        if (!$this->ocultaVivas) {
            return 'sucesos';
        }

        return '(SELECT e.id, e.tipo, e.fecha, e.lugar_ruta, e.actualizado_en, ' . $this->sqlTexto('e', 'descripcion') . ' AS descripcion'
            . ' FROM sucesos e WHERE ' . $this->sqlSucesoVisible('e') . ' AND NOT '
            . \App\Repositories\Genealogy\RetiroRepository::sqlRetirado('suceso', 'e.id') . ')';
    }

    /**
     * SQL boolean: the event aliased $q has no hidden participant, so all of it
     * may be seen. sucesos() is exactly the events for which this holds.
     */
    public function sqlSucesoVisible(string $q): string
    {
        Identificador::alias($q);

        if (!$this->ocultaVivas) {
            return 'TRUE';
        }

        return "NOT EXISTS (SELECT 1 FROM suceso_participantes {$q}_vp JOIN personas {$q}_vq ON {$q}_vq.id = {$q}_vp.persona_id"
            . " WHERE {$q}_vp.suceso_id = {$q}.id AND " . $this->sqlOculta("{$q}_vq") . ')';
    }

    /** registros, without any record that documents an event with a hidden participant or that nobody has read (see Textos). */
    public function registros(): string
    {
        if (!$this->ocultaVivas) {
            return 'registros';
        }

        return '(SELECT g.* FROM registros g WHERE ' . $this->sqlRegistroVisible('g') . ' AND NOT '
            . \App\Repositories\Genealogy\RetiroRepository::sqlRetirado('registro', 'g.id') . ')';
    }

    /**
     * SQL boolean: the record aliased $q documents no event with a hidden participant and its texts were published (registros() is
     * those that also have no pedido de retiro of their own).
     */
    public function sqlRegistroVisible(string $q): string
    {
        Identificador::alias($q);

        if (!$this->ocultaVivas) {
            return 'TRUE';
        }

        return $this->sqlTextoVisible($q) . ' AND NOT EXISTS ('
            . "SELECT 1 FROM registro_sucesos {$q}_rs JOIN suceso_participantes {$q}_rp ON {$q}_rp.suceso_id = {$q}_rs.suceso_id"
            . " JOIN personas {$q}_rq ON {$q}_rq.id = {$q}_rp.persona_id"
            . " WHERE {$q}_rs.registro_id = {$q}.id AND " . $this->sqlOculta("{$q}_rq") . ')';
    }
}
