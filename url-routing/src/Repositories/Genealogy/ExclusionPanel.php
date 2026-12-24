<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Repository;

/**
 * What the review queue (/x/, ExclusionController) lists: the requests waiting for a decision and the ones in force,
 * each with its history and the e-mail to answer to and its temporary block. Read only: the changes are ExclusionRepository's.
 *
 * It never reads the proof nor the reason (what was seen to verify, why it was rejected): whoever reviews wrote them
 * and does not need them on a list, and a list is what gets looked at over a shoulder. Of the person it holds only the
 * id: the page behind it is what a visitor sees.
 */
final class ExclusionPanel extends Repository
{
    /** How many requests in force the queue lists (the pending ones are always all there). */
    public const ACTIVAS_VISIBLES = 200;

    /**
     * @return array{pendientes: list<array<string, mixed>>, activas: list<array<string, mixed>>}
     */
    public function cola(): array
    {
        $repo = new ExclusionRepository($this->db);
        $pendientes = $this->conDetalle($repo, $repo->pendientes());
        // The ones that wait for an answer to their block go first (two working days); the rest keep their order.
        $esperaBloqueo = static fn(array $s): bool => is_array($s['bloqueo']) && $s['bloqueo']['aplicado_en'] === null;
        usort($pendientes, static fn(array $a, array $b): int => $esperaBloqueo($b) <=> $esperaBloqueo($a));

        return [
            'pendientes' => $pendientes,
            'activas' => $this->conDetalle($repo, $this->db->fetchAll(
                "SELECT id, persona_id, solicitante, motivo, creada_en FROM exclusion WHERE estado = 'activa'
                  ORDER BY cambiada_en DESC, id LIMIT " . self::ACTIVAS_VISIBLES
            )),
        ];
    }

    /**
     * @param list<array<string, mixed>> $filas
     * @return list<array<string, mixed>>
     */
    private function conDetalle(ExclusionRepository $repo, array $filas): array
    {
        foreach ($filas as &$fila) {
            $fila['eventos'] = $repo->eventos((string)$fila['id']);
            $fila['contacto'] = $repo->contactoDe((string)$fila['id']);
            $fila['bloqueo'] = $repo->bloqueoDe((string)$fila['id']);
        }

        return $filas;
    }
}
