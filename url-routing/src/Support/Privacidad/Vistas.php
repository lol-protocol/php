<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

/**
 * The tables a visitor reads instead of the real ones: personas, sucesos and registros without what is hidden (the
 * last two are in VistasDeSucesos).
 *
 * Only the owner (see AccessPolicy) sees everything. For anyone else:
 *  - personas() hides a hidden persona's name, sex, surname group and who
 *    contributed it (the name reads NOMBRE_OCULTO if she may be alive,
 *    NOMBRE_PRIVADO for any other cause), but keeps its id and its
 *    parents' ids so family trees keep their shape;
 *  - a hidden persona is also left out of everything that is derived from
 *    names or events and could be searched, sorted or counted: the search,
 *    surname groups, birthplace lists and organization members;
 *  - sucesos() leaves out any event that has a hidden participant, and
 *    registros() any record that documents one, because their dates, places and
 *    descriptions would otherwise give the person away. What a persona who is
 *    visible shows of such an event is only its year (sqlEventoDe()): her own
 *    birth or death is still hers to state, but not the day or the place, which
 *    would point at the living person who was there. Lists of births by place
 *    leave it out altogether, since the place is what they list.
 *
 * A persona is private when she is in no colección that is public (colecciones.publica): a private tree hides its
 * collection, and this hides the people only it holds, or anyone with a persona's id could read what it was meant to
 * keep. One in no colección at all is private too (until December 2026 she was shown): nobody has decided to publish her.
 *
 * The methods return SQL table expressions that REPLACE the tables, so a query
 * cannot forget to hide something: it only ever sees the hidden version. For
 * the owner they are the tables themselves. Everything interpolated here comes
 * from this class (a date it formats, constants), never from a request.
 *
 * Part of App\Support\Privacidad (see its docblock for the rules): it only holds the methods, and reads the
 * same $ocultaVivas, $umbral and $porFila of the class that uses it.
 */
trait Vistas
{
    /**
     * personas, as this request may see them: same columns plus `oculta`
     * (true when the persona is hidden: she may be alive, or is in no public
     * collection). Hidden rows keep id, padre_id and madre_id so trees keep
     * their shape; their name, sex, surname group and contributor are replaced.
     */
    public function personas(): string
    {
        if (!$this->ocultaVivas) {
            return '(SELECT q.*, FALSE AS oculta FROM personas q)';
        }

        $viva = $this->sqlViva('q');
        $reciente = $this->sqlReciente('q');
        $sinFechas = $this->sqlSinFechas('q');
        $privada = $this->sqlPrivada('q');
        $retirada = self::sqlRetirada('q');
        $excluida = self::sqlExcluida('q');

        return "(SELECT b.id,
                CASE WHEN b.oculta THEN CASE WHEN b.viva_presunta THEN '" . self::NOMBRE_OCULTO . "' ELSE '" . self::NOMBRE_PRIVADO . "' END
                     ELSE b.nombres END AS nombres,
                CASE WHEN b.oculta THEN '' ELSE b.apellidos END AS apellidos,
                CASE WHEN b.oculta THEN NULL ELSE b.sexo END AS sexo,
                b.padre_id, b.madre_id,
                CASE WHEN b.oculta THEN NULL ELSE b.grupo_id END AS grupo_id,
                CASE WHEN b.oculta THEN NULL ELSE b.aportado_por END AS aportado_por,
                CASE WHEN b.oculta THEN NULL ELSE b.creado_en END AS creado_en,
                b.oculta
           FROM (SELECT x.*, (x.viva_presunta OR x.reciente OR x.sin_fechas OR x.privada OR x.retirada OR x.excluida) AS oculta
                   FROM (SELECT q.*, {$viva} AS viva_presunta, {$reciente} AS reciente, {$sinFechas} AS sin_fechas, {$privada} AS privada, {$retirada} AS retirada, {$excluida} AS excluida FROM personas q) x) b)";
    }
}
