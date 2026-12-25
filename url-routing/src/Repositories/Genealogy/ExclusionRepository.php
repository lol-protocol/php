<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Exclusion\Avisos;
use App\Repositories\Genealogy\Exclusion\Bloqueo;
use App\Repositories\Genealogy\Exclusion\Consultas;
use App\Repositories\Genealogy\Exclusion\Contacto;
use App\Repositories\Genealogy\Exclusion\Decisiones;
use App\Repositories\Genealogy\Exclusion\Historial;
use App\Repositories\Genealogy\Exclusion\Validacion;
use App\Repositories\Repository;
use App\Support\Nucleo\Tiempo;
use App\Support\Web\FormularioPublico;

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

    /**
     * Stores a new request ('pendiente', with its 'solicitada' event). $id is whatever identifies it (a random token,
     * not a counter), $actor who is asking, as an opaque identifier, $contacto the e-mail to answer to (kept apart: see
     * Contacto), $pideBloqueo whether they ask to hide her meanwhile (see Bloqueo: asking hides nothing). A repeated $id breaks the primary key
     * (\PDOException) and writes nothing.
     *
     * @throws \InvalidArgumentException before writing anything, when an argument is not valid
     * @throws \PDOException when the base refuses it: a repeated id, or the persona already has a request open (018)
     */
    public function solicitar(string $id, int $persona, string $solicitante, string $motivo, string $actor, ?int $ahora = null, ?string $contacto = null, bool $pideBloqueo = false): void
    {
        $id = self::limpio($id, 'id', self::ID_MAX);
        $actor = self::limpio($actor, 'actor', self::ACTOR_MAX);
        if ($persona < 1) {
            throw new \InvalidArgumentException('La persona debe ser un id positivo.');
        }
        self::deLaLista($solicitante, self::SOLICITANTES, 'solicitante');
        self::deLaLista($motivo, self::MOTIVOS, 'motivo');
        if ($contacto !== null && FormularioPublico::contactoInvalido($contacto)) {
            throw new \InvalidArgumentException('El contacto no es un correo válido.');
        }
        $cuando = Tiempo::marca($ahora);

        $this->db->transaction(function () use ($id, $persona, $solicitante, $motivo, $actor, $cuando, $contacto, $pideBloqueo): void {
            $this->db->execute(
                "INSERT INTO exclusion (id, persona_id, solicitante, motivo, estado, creada_en, cambiada_en) VALUES (?, ?, ?, ?, 'pendiente', ?, ?)",
                [$id, $persona, $solicitante, $motivo, $cuando, $cuando]
            );
            $this->evento($id, 'solicitada', $actor, $cuando);
            if ($contacto !== null) {
                $this->db->execute('INSERT INTO exclusion_contacto (exclusion_id, correo) VALUES (?, ?)', [$id, $contacto]);
            }
            if ($pideBloqueo) {
                $this->db->execute('INSERT INTO exclusion_bloqueo (exclusion_id, pedido_en) VALUES (?, ?)', [$id, $cuando]);
            }
        });
    }
}
