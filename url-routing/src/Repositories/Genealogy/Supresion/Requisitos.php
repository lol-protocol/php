<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

use App\Repositories\Repository;

/**
 * What must be true before the owner's tool erases a persona or records a correction about her: she exists, and the
 * pedido de retiro that asked for it (if any) is about her. Part of SupresionRepository.
 */
final class Requisitos extends Repository
{
    /** @throws \DomainException when there is no such persona */
    public function exigirPersona(int $id): void
    {
        if ($this->db->fetchValue('SELECT 1 FROM personas WHERE id = ?', [$id]) === null) {
            throw new \DomainException("No existe la persona {$id}.");
        }
    }

    /** @throws \DomainException when $pedido is not a pedido de retiro about this persona */
    public function exigirPedidoSobre(int $id, ?int $pedido): void
    {
        if ($pedido === null) {
            return;
        }
        $fila = $this->db->fetchOne('SELECT tipo, recurso_id FROM pedidos_retiro WHERE id = ?', [$pedido]);
        if ($fila === null) {
            throw new \DomainException("No existe el pedido de retiro {$pedido}.");
        }
        if ($fila['tipo'] !== 'persona' || (int)$fila['recurso_id'] !== $id) {
            throw new \DomainException("El pedido de retiro {$pedido} no es sobre la persona {$id}.");
        }
    }
}
