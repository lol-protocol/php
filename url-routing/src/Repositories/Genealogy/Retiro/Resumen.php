<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Retiro;

/**
 * The part of a pedido that every list and notice shares.
 *
 * Part of App\Repositories\Genealogy\RetiroRepository: it only holds the method.
 */
trait Resumen
{
    /**
     * What every notice says of a pedido, typed: which one, about which page and why.
     *
     * @param array<string, mixed> $fila
     * @return array{id: int, tipo: string, recurso_id: int, motivo: string}
     */
    private static function resumen(array $fila): array
    {
        return [
            'id' => (int)$fila['id'],
            'tipo' => (string)$fila['tipo'],
            'recurso_id' => (int)$fila['recurso_id'],
            'motivo' => (string)$fila['motivo'],
        ];
    }
}
