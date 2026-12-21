<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Exclusion;

/**
 * Reading an exclusion, the pending ones and the history of one.
 *
 * Part of App\Repositories\Genealogy\ExclusionRepository (its constants and state): it only holds the methods.
 */
trait Consultas
{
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

    /** How many requests wait for a decision: what the public form caps. */
    public function pendientesEnTotal(): int
    {
        return (int)$this->db->fetchValue("SELECT COUNT(*) FROM exclusion WHERE estado = 'pendiente'");
    }

    /** Whether a request on this persona is already waiting or in force: asking again adds nothing. */
    public function abiertaPara(int $persona): bool
    {
        return $this->db->fetchValue("SELECT 1 FROM exclusion WHERE persona_id = ? AND estado IN ('pendiente', 'activa')", [$persona]) !== null;
    }

    /**
     * Whether the persona exists, hidden or not, so the public form does not store a request on nobody. It only decides
     * whether to write: the form answers the same either way, so this never reaches a page.
     */
    public function personaExiste(int $persona): bool
    {
        return $this->db->fetchValue('SELECT 1 FROM personas WHERE id = ?', [$persona]) !== null;
    }
}
