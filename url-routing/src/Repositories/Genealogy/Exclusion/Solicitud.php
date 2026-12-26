<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Exclusion;

use App\Support\Nucleo\Tiempo;
use App\Support\Web\FormularioPublico;

/**
 * Asking for an exclusion: the one method that creates a request.
 *
 * Part of App\Repositories\Genealogy\ExclusionRepository (its constants and state): it only holds the method.
 */
trait Solicitud
{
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

        $this->db->transaccion(function () use ($id, $persona, $solicitante, $motivo, $actor, $cuando, $contacto, $pideBloqueo): void {
            $this->db->ejecutar(
                "INSERT INTO exclusion (id, persona_id, solicitante, motivo, estado, creada_en, cambiada_en) VALUES (?, ?, ?, ?, 'pendiente', ?, ?)",
                [$id, $persona, $solicitante, $motivo, $cuando, $cuando]
            );
            $this->evento($id, 'solicitada', $actor, $cuando);
            if ($contacto !== null) {
                $this->db->ejecutar('INSERT INTO exclusion_contacto (exclusion_id, correo) VALUES (?, ?)', [$id, $contacto]);
            }
            if ($pideBloqueo) {
                $this->db->ejecutar('INSERT INTO exclusion_bloqueo (exclusion_id, pedido_en) VALUES (?, ?)', [$id, $cuando]);
            }
        });
    }
}
