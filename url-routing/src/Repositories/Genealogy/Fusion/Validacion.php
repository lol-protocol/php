<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Fusion;

/**
 * The checks before a merge and moving the rows of one persona to the other.
 *
 * Part of App\Repositories\Genealogy\FusionRepository (its constants and state): it only holds the methods.
 */
trait Validacion
{
    /** Refuses a merge that would leave the tree inconsistent. */
    private function validar(int $duplicado, int $vigente): void
    {
        if ($duplicado === $vigente) {
            throw new \DomainException('Una persona no se puede fusionar consigo misma.');
        }

        $filas = $this->db->fetchAll('SELECT id, padre_id, madre_id FROM personas WHERE id IN (?, ?)', [$duplicado, $vigente]);
        if (count($filas) !== 2) {
            throw new \DomainException('Las dos personas tienen que existir.');
        }

        foreach ($filas as $fila) {
            $otra = (int)$fila['id'] === $duplicado ? $vigente : $duplicado;
            if ((int)$fila['padre_id'] === $otra || (int)$fila['madre_id'] === $otra) {
                throw new \DomainException('Una es madre o padre de la otra: no pueden ser la misma persona.');
            }
        }

        // Una persona con una exclusión por resolver (pendiente) o vigente (activa) no se fusiona: la que se
        // borra se llevaría su exclusión (la tabla no tiene REFERENCES, y quedaría apuntando a un id que ya
        // no existe), y la que se queda la perdería o la heredaría sin que nadie lo haya decidido. Se
        // resuelve primero, en la exclusión. Una rechazada o una revocada ya no aplica a nadie: se conserva
        // y pasa a la que se queda (ver fusionar()).
        $exclusiones = $this->contar(
            "FROM exclusion WHERE persona_id IN (?, ?) AND estado IN ('pendiente', 'activa')",
            [$duplicado, $vigente]
        );
        if ($exclusiones > 0) {
            throw new \DomainException('Una de las dos tiene una exclusión pendiente o activa: resuélvela antes de fusionar.');
        }

        $this->sinPedidosDeRetiro('persona', $duplicado, $vigente);

        $vinculadas = $this->contar(
            'FROM vinculos WHERE (persona_a = ? AND persona_b = ?) OR (persona_a = ? AND persona_b = ?)',
            [$duplicado, $vigente, $vigente, $duplicado]
        );
        if ($vinculadas > 0) {
            throw new \DomainException('Tienen un vínculo entre sí: no pueden ser la misma persona.');
        }
    }

    /**
     * Moves $tabla's rows from $duplicado to $vigente; a row the one that stays
     * already has (same keys) is dropped instead of duplicated. Table and column
     * names come from RELACIONES, never from a request.
     *
     * @param list<string> $clave
     * @param list<string> $otras
     */
    private function mover(string $tabla, array $clave, array $otras, int $duplicado, int $vigente): void
    {
        $columnas = implode(', ', array_merge($clave, $otras));
        $mismaClave = implode(' AND ', array_map(static fn(string $c): string => "e.{$c} = d.{$c}", $clave));

        $this->db->execute(
            "INSERT INTO {$tabla} (persona_id, {$columnas})
             SELECT CAST(? AS BIGINT), {$columnas} FROM {$tabla} d
              WHERE d.persona_id = ?
                AND NOT EXISTS (SELECT 1 FROM {$tabla} e WHERE e.persona_id = ? AND {$mismaClave})",
            [$vigente, $duplicado, $vigente]
        );
        $this->db->execute("DELETE FROM {$tabla} WHERE persona_id = ?", [$duplicado]);
    }
}
