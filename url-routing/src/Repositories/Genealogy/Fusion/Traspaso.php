<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Fusion;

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
        $this->db->execute(
            "UPDATE {$tabla} SET " . implode(', ', $asignaciones) . ', actualizado_en = CURRENT_TIMESTAMP WHERE id = ?',
            [...array_fill(0, count($columnas), $duplicado), $vigente]
        );
    }

    /** What pointed at the other in $columna points at the one that stays; $fechar, for the tables that date their pages. */
    private function reapuntar(string $tabla, string $columna, int $duplicado, int $vigente, bool $fechar = false): void
    {
        $fecha = $fechar ? ', actualizado_en = CURRENT_TIMESTAMP' : '';
        $this->db->execute("UPDATE {$tabla} SET {$columna} = ?{$fecha} WHERE {$columna} = ?", [$vigente, $duplicado]);
    }

    /** Deletes the other and leaves its id, and the ones it had taken before, as an alias of the one that stays. */
    private function dejarComoAlias(string $tabla, string $tablaDeAlias, string $columna, int $duplicado, int $vigente): void
    {
        $this->reapuntar($tablaDeAlias, $columna, $duplicado, $vigente);
        $this->db->execute("DELETE FROM {$tabla} WHERE id = ?", [$duplicado]);
        $this->db->execute("INSERT INTO {$tablaDeAlias} (id, {$columna}) VALUES (?, ?)", [$duplicado, $vigente]);
    }
}
