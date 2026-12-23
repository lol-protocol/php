<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Supresion\AccesoPersona;
use App\Repositories\Genealogy\Supresion\Borrado;
use App\Repositories\Genealogy\Supresion\Constancias;
use App\Repositories\Genealogy\Supresion\Lecturas;
use App\Repositories\Genealogy\Supresion\Menciones;
use App\Repositories\Genealogy\Supresion\Reaplicacion;
use App\Repositories\Genealogy\Supresion\ResumenLegible;
use App\Repositories\Repository;
use App\Support\Datos\Database;
use App\Support\Privacidad;

/**
 * The owner's tool to answer a person who asks what the site holds about them (acceso) or to have it erased
 * (suprimir), run from bin/persona.php. It never serves a page. Hiding a persona (a pedido de retiro) leaves the
 * data in the database; this removes it (what exactly: Supresion\Constancias).
 *
 * It cannot read free text: a title, a description or a note may still name her. menciones() finds those rows for
 * a person to read, and nothing is changed there.
 *
 * This class keeps the public interface; the work is in Supresion/ (AccesoPersona, ResumenLegible, Borrado,
 * Requisitos, Constancias, Reaplicacion, Menciones).
 */
final class SupresionRepository extends Repository
{
    use Lecturas;

    private readonly AccesoPersona $acceso;
    private readonly ResumenLegible $resumenLegible;
    private readonly Borrado $borrado;
    private readonly Constancias $constancias;
    private readonly Reaplicacion $reaplicacion;
    private readonly Menciones $menciones;

    public function __construct(Database $db, ?Privacidad $privacidad = null)
    {
        parent::__construct($db, $privacidad);
        $this->acceso = new AccesoPersona($db, $this->privacidad);
        $this->resumenLegible = new ResumenLegible($this->acceso);
        $this->borrado = new Borrado($db, $this->privacidad);
        $this->constancias = new Constancias($db, $this->privacidad);
        $this->reaplicacion = new Reaplicacion($db, $this->privacidad);
        $this->menciones = new Menciones($db, $this->privacidad);
    }

    /**
     * Removes a persona in one transaction and records it (see Constancias).
     *
     * @return array<string, int> what was removed (see resumen())
     * @throws \DomainException when there is no such persona or no such pedido
     */
    public function suprimir(int $id, ?int $pedido = null): array
    {
        return $this->constancias->suprimir($id, $pedido);
    }

    /**
     * Records that a field ('tabla.columna') of a persona's ficha was corrected by hand, never its values; returns the number of the record.
     *
     * @throws \DomainException when there is no such persona or pedido, or $que is not 'tabla.columna'
     */
    public function rectificar(int $id, string $que, ?int $pedido = null): int
    {
        return $this->constancias->rectificar($id, $que, $pedido);
    }

    /** @return list<int> personas in the database although they were erased: what is left after restoring an old backup */
    public function volvieron(): array
    {
        return $this->reaplicacion->volvieron();
    }

    /** @return list<int> the ids of the personas volvieron() lists, removed again (the record of her erasure is already there) */
    public function reaplicar(): array
    {
        return $this->reaplicacion->reaplicar($this->borrado);
    }

}
