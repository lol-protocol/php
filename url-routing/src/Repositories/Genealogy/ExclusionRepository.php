<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Exclusion\Avisos;
use App\Repositories\Genealogy\Exclusion\Bloqueo;
use App\Repositories\Genealogy\Exclusion\Consultas;
use App\Repositories\Genealogy\Exclusion\Contacto;
use App\Repositories\Genealogy\Exclusion\Decisiones;
use App\Repositories\Genealogy\Exclusion\Historial;
use App\Repositories\Genealogy\Exclusion\Solicitud;
use App\Repositories\Genealogy\Exclusion\Validacion;
use App\Repositories\Repository;

/**
 * The exclusions (table `exclusion`, migration 016) and their history (`exclusion_evento`, migration 017): a person
 * who asked, or whose relative or proxy asked, not to be shown. Only an 'activa' exclusion hides anyone,
 * or a pending one while its temporary block lasts (Privacidad::sqlExcluida()); this repository is how an exclusion is asked for, verified, rejected and revoked.
 *
 * The states are pendiente -> activa | rechazada, and activa -> revocada. Each change is an UPDATE guarded by the
 * state it comes from (`WHERE estado = ?`), so two people deciding the same request at once cannot both win: the
 * second finds the state changed and gets false. The change and its event are one transaction: a state with no event
 * would leave the record without the line that says who did it.
 *
 * exclusion_evento is append-only, and this class is what guarantees it: it has no trigger (the Migrator does not
 * take procedural bodies), so the rule is that nothing here updates or deletes from it (ExclusionRepositoryTest
 * reads this file to check it). The event holds the fact, the actor and the time; never the proof or the reason.
 *
 * The lists mirror the enums of personas-especiales/ (Solicitante, Motivo, RazonRechazo, TipoEvento); the test of
 * that module compares the tables, and ExclusionRepositoryTest compares these lists with the CHECKs of both engines.
 * No category of the person (religion, origin, group) is stored: nothing here takes one.
 */
final class ExclusionRepository extends Repository
{
    use Avisos;
    use Bloqueo;
    use Consultas;
    use Contacto;
    use Decisiones;
    use Historial;
    use Solicitud;
    use Validacion;

    /** Who is asking. */
    public const SOLICITANTES = ['persona', 'familiar_fallecido', 'apoderado'];

    public const MOTIVOS = ['privacidad_personal', 'seguridad', 'asociacion_con_familiar', 'otro'];

    /** Why a request was rejected: a closed list, never free text about a person. */
    public const RAZONES = ['sin_prueba_suficiente', 'no_corresponde', 'duplicada', 'otra'];

    /** What happened to a request: one per change of state, plus its start. */
    public const EVENTOS = ['solicitada', 'verificada', 'rechazada', 'revocada'];

    /** Longest id of a request, and longest actor: the CHECKs of the table. */
    public const ID_MAX = 64;
    public const ACTOR_MAX = 64;

    /** Longest proof the table keeps. */
    public const PRUEBA_MAX = 1000;

    /** Las que esperan una decisión, y si su bloqueo temporal espera respuesta (ver Exclusion\Avisos). */
    private const EN_ESPERA = "SELECT e.id, e.creada_en, (SELECT COUNT(*) FROM exclusion_bloqueo b WHERE b.exclusion_id = e.id AND b.aplicado_en IS NULL) AS bloqueo_pedido
                                 FROM exclusion e WHERE e.estado = 'pendiente'";
}
