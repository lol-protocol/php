<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Privacidad;

/**
 * The tables as a request may see them: SQL table expressions that REPLACE personas, sucesos and registros, so a query
 * cannot forget to hide something. For the owner they are the tables themselves.
 */
final class VistasEnmascaradas
{
    public function __construct(private readonly Privacidad $privacidad)
    {
    }

    /**
     * personas, as this request may see them: same columns plus `oculta`
     * (true when the persona is hidden: she may be alive, or is only in private
     * collections). Hidden rows keep id, padre_id and madre_id so trees keep
     * their shape; their name, sex, surname group and contributor are replaced.
     */
    public function personas(): string
    {
        if (!$this->privacidad->ocultaVivas()) {
            return '(SELECT q.*, FALSE AS oculta FROM personas q)';
        }

        $viva = $this->privacidad->sqlViva('q');
        $privada = $this->privacidad->sqlPrivada('q');
        $retirada = Privacidad::sqlRetirada('q');
        $excluida = Privacidad::sqlExcluida('q');

        return "(SELECT b.id,
                CASE WHEN b.oculta THEN CASE WHEN b.viva_presunta THEN '" . Privacidad::NOMBRE_OCULTO . "' ELSE '" . Privacidad::NOMBRE_PRIVADO . "' END
                     ELSE b.nombres END AS nombres,
                CASE WHEN b.oculta THEN '' ELSE b.apellidos END AS apellidos,
                CASE WHEN b.oculta THEN NULL ELSE b.sexo END AS sexo,
                b.padre_id, b.madre_id,
                CASE WHEN b.oculta THEN NULL ELSE b.grupo_id END AS grupo_id,
                CASE WHEN b.oculta THEN NULL ELSE b.aportado_por END AS aportado_por,
                CASE WHEN b.oculta THEN NULL ELSE b.creado_en END AS creado_en,
                b.oculta
           FROM (SELECT x.*, (x.viva_presunta OR x.privada OR x.retirada OR x.excluida) AS oculta
                   FROM (SELECT q.*, {$viva} AS viva_presunta, {$privada} AS privada, {$retirada} AS retirada, {$excluida} AS excluida FROM personas q) x) b)";
    }

    /** sucesos, without any event that has a hidden participant. */
    public function sucesos(): string
    {
        if (!$this->privacidad->ocultaVivas()) {
            return 'sucesos';
        }

        return '(SELECT e.* FROM sucesos e WHERE ' . $this->sqlSucesoVisible('e') . ' AND NOT '
            . RetiroRepository::sqlRetirado('suceso', 'e.id') . ')';
    }

    /**
     * SQL boolean: the event aliased $q has no hidden participant, so all of it
     * may be seen. sucesos() is exactly the events for which this holds.
     */
    public function sqlSucesoVisible(string $q): string
    {
        Sql::alias($q);

        if (!$this->privacidad->ocultaVivas()) {
            return 'TRUE';
        }

        return "NOT EXISTS (SELECT 1 FROM suceso_participantes {$q}_vp JOIN personas {$q}_vq ON {$q}_vq.id = {$q}_vp.persona_id"
            . " WHERE {$q}_vp.suceso_id = {$q}.id AND " . $this->privacidad->sqlOculta("{$q}_vq") . ')';
    }

    /** registros, without any record that documents an event with a hidden participant. */
    public function registros(): string
    {
        if (!$this->privacidad->ocultaVivas()) {
            return 'registros';
        }

        return '(SELECT g.* FROM registros g WHERE ' . $this->sqlRegistroVisible('g') . ' AND NOT '
            . RetiroRepository::sqlRetirado('registro', 'g.id') . ')';
    }

    /**
     * SQL boolean: the record aliased $q documents no event with a hidden participant (registros() is
     * those that also have no pedido de retiro of their own).
     */
    public function sqlRegistroVisible(string $q): string
    {
        Sql::alias($q);

        if (!$this->privacidad->ocultaVivas()) {
            return 'TRUE';
        }

        return 'NOT EXISTS ('
            . "SELECT 1 FROM registro_sucesos {$q}_rs JOIN suceso_participantes {$q}_rp ON {$q}_rp.suceso_id = {$q}_rs.suceso_id"
            . " JOIN personas {$q}_rq ON {$q}_rq.id = {$q}_rp.persona_id"
            . " WHERE {$q}_rs.registro_id = {$q}.id AND " . $this->privacidad->sqlOculta("{$q}_rq") . ')';
    }
}
