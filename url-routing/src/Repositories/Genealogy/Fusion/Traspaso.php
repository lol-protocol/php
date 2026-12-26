<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Fusion;

use App\Repositories\Genealogy\RetiroRepository;

/**
 * The steps both merges share (two personas, two grupos): the one that stays takes what it lacks and what pointed at the
 * other, whose id becomes an alias. Table and column names come from the repository's own code, never from a request.
 *
 * Part of a repository that extends App\Repositories\Repository (its $this->db): it only holds the methods.
 */
trait Traspaso
{
    /**
     * The one that stays keeps what it has and takes from the other the $columnas it has empty.
     *
     * @param list<string> $columnas
     */
    private function completar(string $tabla, array $columnas, int $duplicado, int $vigente): void
    {
        $asignaciones = array_map(
            static fn(string $c): string => "{$c} = COALESCE({$c}, (SELECT d.{$c} FROM {$tabla} d WHERE d.id = ?))",
            $columnas
        );
        $this->db->ejecutar(
            "UPDATE {$tabla} SET " . implode(', ', $asignaciones) . ', actualizado_en = CURRENT_TIMESTAMP WHERE id = ?',
            [...array_fill(0, count($columnas), $duplicado), $vigente]
        );
    }

    /**
     * Refuses a merge that would quietly undo or lose a pedido de retiro. A page the owner hid or withdrew answers 410 on
     * its id; merged away, that id would redirect and its data would show under the one that stays. And a pedido waiting
     * on the one that disappears would point at nothing, so its deadline would hide nothing.
     *
     * @throws \DomainException
     */
    private function sinPedidosDeRetiro(string $tipo, int $duplicado, int $vigente): void
    {
        $frenan = $this->contar('FROM pedidos_retiro WHERE tipo = ? AND ' . RetiroRepository::FRENA_UNA_FUSION, [$tipo, $duplicado, $vigente, $duplicado]);
        if ($frenan > 0) {
            throw new \DomainException('Hay un pedido de retiro que lo impide (una página oculta o retirada, o un pedido sin decidir sobre la que desaparece): resuélvelo en /0/3/ antes de fusionar.');
        }
    }

    /** How many pedidos de retiro are about the $tipo $id. */
    private function pedidosDe(string $tipo, int $id): int
    {
        return $this->contar('FROM pedidos_retiro WHERE tipo = ? AND recurso_id = ?', [$tipo, $id]);
    }

    /** The pedidos left on the duplicate (rejected ones, after sinPedidosDeRetiro()) go on being about the one that stays. */
    private function reapuntarPedidos(string $tipo, int $duplicado, int $vigente): void
    {
        $this->db->ejecutar('UPDATE pedidos_retiro SET recurso_id = ? WHERE tipo = ? AND recurso_id = ?', [$vigente, $tipo, $duplicado]);
    }

    /** What pointed at the other in $columna points at the one that stays; $fechar, for the tables that date their pages. */
    private function reapuntar(string $tabla, string $columna, int $duplicado, int $vigente, bool $fechar = false): void
    {
        $fecha = $fechar ? ', actualizado_en = CURRENT_TIMESTAMP' : '';
        $this->db->ejecutar("UPDATE {$tabla} SET {$columna} = ?{$fecha} WHERE {$columna} = ?", [$vigente, $duplicado]);
    }

    /** Deletes the other and leaves its id, and the ones it had taken before, as an alias of the one that stays. */
    private function dejarComoAlias(string $tabla, string $tablaDeAlias, string $columna, int $duplicado, int $vigente): void
    {
        $this->reapuntar($tablaDeAlias, $columna, $duplicado, $vigente);
        $this->db->ejecutar("DELETE FROM {$tabla} WHERE id = ?", [$duplicado]);
        $this->db->ejecutar("INSERT INTO {$tablaDeAlias} (id, {$columna}) VALUES (?, ?)", [$duplicado, $vigente]);
    }
}
