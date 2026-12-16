<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Supresion\AccesoPersona;
use App\Repositories\Genealogy\Supresion\Borrado;
use App\Repositories\Genealogy\Supresion\Constancias;
use App\Repositories\Genealogy\Supresion\Menciones;
use App\Repositories\Genealogy\Supresion\Reaplicacion;
use App\Repositories\Genealogy\Supresion\ResumenLegible;
use App\Repositories\Repository;
use App\Support\Datos\Database;
use App\Support\Privacidad;

/**
 * The owner's tool to answer a person who asks what the site holds about them (acceso) or to have it erased
 * (suprimir), run from bin/persona.php. It never serves a page. Hiding a persona (a pedido de retiro) leaves the
 * data in the database; this removes it:
 *
 *  - her events where she is the only participant go, with their links to records; the ones shared with
 *    other people stay (they are also the others' data) with her taken off;
 *  - her family links, her place in colecciones and organizaciones and the ids that used to redirect to her go;
 *  - her children keep their rows and lose the link to her as their padre or madre;
 *  - her row goes.
 *
 * What it cannot do is read free text: a title, a description or a note may still name her. menciones() finds
 * those rows for a person to read, and nothing is changed there.
 *
 * What stays is supresiones_persona: her id, when, the pedido that asked for it and a count of the rows removed
 * (no name), enough to prove it was done and to do it again after restoring an old backup (reaplicar()).
 *
 * This class keeps the public interface and the transactions; the work is in Supresion/ (AccesoPersona, ResumenLegible,
 * Borrado, Requisitos, Reaplicacion, Menciones).
 */
final class SupresionRepository extends Repository
{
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

    /** @return array<string, mixed>|null everything the site holds about her (see AccesoPersona); null when there is no such persona */
    public function acceso(int $id): ?array
    {
        return $this->acceso->de($id);
    }

    /** Whether a visitor is shown the persona as hidden (alive, private or withdrawn). */
    public function oculta(int $id): bool
    {
        return $this->acceso->oculta($id);
    }

    /** @return string|null a draft of what to tell her (see ResumenLegible); null when there is no such persona */
    public function resumenLegible(int $id): ?string
    {
        return $this->resumenLegible->de($id);
    }

    /** @return array<string, int> what suprimir() would remove (what => how many rows), without changing anything */
    public function resumen(int $id): array
    {
        return $this->borrado->resumen($id);
    }

    /**
     * Removes a persona (see the class comment), in one transaction, and records it.
     *
     * @param int|null $pedido the pedido de retiro that asked for it, for the record
     * @return array<string, int> what was removed (see resumen())
     * @throws \DomainException when there is no such persona or no such pedido
     */
    public function suprimir(int $id, ?int $pedido = null): array
    {
        return $this->constancias->suprimir($id, $pedido);
    }

    /**
     * Records that a field of a persona's ficha was corrected by hand ('tabla.columna'), never its values.
     *
     * @param string $que 'tabla.columna', lowercase letters and underscores
     * @param int|null $pedido the pedido de retiro that asked for it, for the record
     * @return int the number of the record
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

    /** @return array<string, array{total: int, ids: list<int>}> where free text names her ("table.column" => where), to read by hand (see Menciones) */
    public function menciones(string $nombres, string $apellidos): array
    {
        return $this->menciones->de($nombres, $apellidos);
    }
}
