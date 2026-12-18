<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Repository;

/**
 * The exclusions (table `exclusion`, migration 016) and their history (`exclusion_evento`, migration 017): a person
 * who asked, or whose relative or proxy asked, not to be shown. Only an 'activa' exclusion hides anyone
 * (Privacidad::sqlExcluida()); this repository is how an exclusion is asked for, verified, rejected and revoked.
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

    /**
     * Stores a new request ('pendiente', with its 'solicitada' event). $id is whatever identifies it (a random token,
     * not a counter), $actor who is asking, as an opaque identifier. A repeated $id breaks the primary key
     * (\PDOException) and writes nothing.
     *
     * @throws \InvalidArgumentException before writing anything, when an argument is not valid
     */
    public function solicitar(string $id, int $persona, string $solicitante, string $motivo, string $actor, ?int $ahora = null): void
    {
        $id = self::limpio($id, 'id', self::ID_MAX);
        $actor = self::limpio($actor, 'actor', self::ACTOR_MAX);
        if ($persona < 1) {
            throw new \InvalidArgumentException('La persona debe ser un id positivo.');
        }
        self::deLaLista($solicitante, self::SOLICITANTES, 'solicitante');
        self::deLaLista($motivo, self::MOTIVOS, 'motivo');
        $cuando = self::fecha($ahora);

        $this->db->transaction(function () use ($id, $persona, $solicitante, $motivo, $actor, $cuando): void {
            $this->db->execute(
                "INSERT INTO exclusion (id, persona_id, solicitante, motivo, estado, creada_en, cambiada_en) VALUES (?, ?, ?, ?, 'pendiente', ?, ?)",
                [$id, $persona, $solicitante, $motivo, $cuando, $cuando]
            );
            $this->evento($id, 'solicitada', $actor, $cuando);
        });
    }

    /**
     * pendiente -> activa, with the proof that was checked (what was seen, not a copy of the document). From this
     * moment the person is hidden. False when the request does not exist or is not pendiente.
     *
     * @throws \InvalidArgumentException
     */
    public function verificar(string $id, string $prueba, string $actor, ?int $ahora = null): bool
    {
        $prueba = self::limpio($prueba, 'prueba', self::PRUEBA_MAX, true);

        return $this->cambiar($id, 'pendiente', 'activa', 'verificada', $actor, $ahora, 'prueba = ?', [$prueba]);
    }

    /**
     * pendiente -> rechazada, with a reason from RAZONES. Nothing is hidden. False when the request does not exist or
     * is not pendiente.
     *
     * @throws \InvalidArgumentException
     */
    public function rechazar(string $id, string $razon, string $actor, ?int $ahora = null): bool
    {
        self::deLaLista($razon, self::RAZONES, 'razón');

        return $this->cambiar($id, 'pendiente', 'rechazada', 'rechazada', $actor, $ahora, 'razon = ?', [$razon]);
    }

    /**
     * activa -> revocada: the person is shown again. The proof stays (the record of what was verified). False when
     * the request does not exist or is not activa.
     *
     * @throws \InvalidArgumentException
     */
    public function revocar(string $id, string $actor, ?int $ahora = null): bool
    {
        return $this->cambiar($id, 'activa', 'revocada', 'revocada', $actor, $ahora, null, []);
    }

    /** @return array<string, mixed>|null the whole row (with the proof: for whoever reviews it), or null */
    public function find(string $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM exclusion WHERE id = ?', [$id]);
    }

    /**
     * The requests waiting for a decision, oldest first. Not the proof (there is none yet) and nothing about the
     * person but their id.
     *
     * @return list<array<string, mixed>>
     */
    public function pendientes(): array
    {
        return $this->db->fetchAll(
            "SELECT id, persona_id, solicitante, motivo, creada_en FROM exclusion WHERE estado = 'pendiente' ORDER BY creada_en, id"
        );
    }

    /**
     * What happened to a request, in order.
     *
     * @return list<array<string, mixed>>
     */
    public function eventos(string $id): array
    {
        return $this->db->fetchAll(
            'SELECT orden, tipo, actor, ocurrido_en FROM exclusion_evento WHERE exclusion_id = ? ORDER BY orden',
            [$id]
        );
    }

    /**
     * Moves the request from $desde to $hacia (adding $extra to the SET: the proof or the reason) and appends $evento,
     * together. The WHERE has the state it must still be in. False when no request changed.
     *
     * @param list<string> $valores the values of $extra
     */
    private function cambiar(string $id, string $desde, string $hacia, string $evento, string $actor, ?int $ahora, ?string $extra, array $valores): bool
    {
        $actor = self::limpio($actor, 'actor', self::ACTOR_MAX);
        $cuando = self::fecha($ahora);
        $asigna = "estado = ?, cambiada_en = ?" . ($extra === null ? '' : ", {$extra}");

        return $this->db->transaction(function () use ($id, $desde, $hacia, $evento, $actor, $cuando, $asigna, $valores): bool {
            $cambiadas = $this->db->execute(
                "UPDATE exclusion SET {$asigna} WHERE id = ? AND estado = ?",
                [$hacia, $cuando, ...$valores, $id, $desde]
            );
            if ($cambiadas !== 1) {
                return false;
            }
            $this->evento($id, $evento, $actor, $cuando);

            return true;
        });
    }

    /** Appends one event. Only INSERT: nothing in this class touches an event that is already written. */
    private function evento(string $id, string $tipo, string $actor, string $cuando): void
    {
        $orden = $this->db->siguienteNumero('exclusion_evento', 'orden', ['exclusion_id' => $id]);
        $this->db->execute(
            'INSERT INTO exclusion_evento (exclusion_id, orden, tipo, actor, ocurrido_en) VALUES (?, ?, ?, ?, ?)',
            [$id, $orden, $tipo, $actor, $cuando]
        );
    }

    /**
     * A text that enters the table: valid UTF-8, trimmed, not empty, not longer than $max and with no control
     * characters (a line break is allowed only in free text, the proof). The same rule as personas-especiales/ (Texto).
     *
     * @throws \InvalidArgumentException
     */
    private static function limpio(string $valor, string $campo, int $max, bool $permiteSaltos = false): string
    {
        if (!mb_check_encoding($valor, 'UTF-8')) {
            throw new \InvalidArgumentException("El campo {$campo} no es UTF-8 válido.");
        }
        // Only real spaces: PHP's trim() would also drop a trailing NUL, which is a control character to refuse.
        $limpio = trim($valor, " \t\n\r\x0B");
        if ($limpio === '') {
            throw new \InvalidArgumentException("El campo {$campo} no puede estar vacío.");
        }
        if (mb_strlen($limpio, 'UTF-8') > $max) {
            throw new \InvalidArgumentException("El campo {$campo} pasa de {$max} caracteres.");
        }
        if (preg_match($permiteSaltos ? '/[^\P{Cc}\n\r\t]/u' : '/\p{Cc}/u', $limpio) === 1) {
            throw new \InvalidArgumentException("El campo {$campo} tiene caracteres de control.");
        }

        return $limpio;
    }

    /**
     * @param list<string> $lista
     * @throws \InvalidArgumentException
     */
    private static function deLaLista(string $valor, array $lista, string $campo): void
    {
        if (!in_array($valor, $lista, true)) {
            throw new \InvalidArgumentException("El campo {$campo} no está en la lista cerrada.");
        }
    }

    /** A unix time ($ahora, else now) as the TIMESTAMP text every column of this repository holds. */
    private static function fecha(?int $ahora = null): string
    {
        return date('Y-m-d H:i:s', $ahora ?? time());
    }
}
