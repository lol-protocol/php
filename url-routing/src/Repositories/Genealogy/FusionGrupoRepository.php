<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Fusion\Traspaso;
use App\Repositories\Repository;

/**
 * Merges a duplicate grupo (surname) into the one that stays, in one transaction: its personas move to the one
 * that stays, which keeps what it has and takes the origin and description it lacks; the duplicate is deleted
 * and its id becomes an alias (grupo_alias), so its URLs redirect instead of breaking. The same idea as
 * FusionRepository, for the type most likely to be created twice (Garcia and García).
 */
final class FusionGrupoRepository extends Repository
{
    use Traspaso;

    /**
     * What a merge would move, without changing anything.
     *
     * @return array<string, int> what => how many rows
     */
    public function resumen(int $duplicado): array
    {
        return [
            'personas' => $this->contar('FROM personas WHERE grupo_id = ?', [$duplicado]),
            'alias' => $this->contar('FROM grupo_alias WHERE grupo_id = ?', [$duplicado]),
            'pedidos_retiro' => $this->pedidosDe('grupo', $duplicado),
        ];
    }

    /** @throws \DomainException when the two can't be merged (see validar()) */
    public function fusionar(int $duplicado, int $vigente): void
    {
        $this->db->transaccion(function () use ($duplicado, $vigente): void {
            $this->validar($duplicado, $vigente);

            $this->completar('grupos', ['origen', 'descripcion'], $duplicado, $vigente);
            $this->reapuntar('personas', 'grupo_id', $duplicado, $vigente, fechar: true);
            $this->reapuntarPedidos('grupo', $duplicado, $vigente);
            $this->dejarComoAlias('grupos', 'grupo_alias', 'grupo_id', $duplicado, $vigente);
        });
    }

    /** Refuses a merge that makes no sense, or that would undo or lose a pedido de retiro (see sinPedidosDeRetiro()). */
    private function validar(int $duplicado, int $vigente): void
    {
        if ($duplicado === $vigente) {
            throw new \DomainException('Un grupo no se puede fusionar consigo mismo.');
        }

        $existen = $this->contar('FROM grupos WHERE id IN (?, ?)', [$duplicado, $vigente]);
        if ($existen !== 2) {
            throw new \DomainException('Los dos grupos tienen que existir.');
        }

        $this->sinPedidosDeRetiro('grupo', $duplicado, $vigente);
    }
}
