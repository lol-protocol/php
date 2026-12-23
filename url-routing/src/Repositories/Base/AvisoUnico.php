<?php

declare(strict_types=1);

namespace App\Repositories\Base;

use App\Support\Nucleo\Tiempo;

/**
 * Telling the owner about each row once: what bin/pedidos-retiro.php and bin/solicitudes.php mail as «new».
 *
 * Part of a repository that extends App\Repositories\Repository (its $this->db): it only holds the method.
 */
trait AvisoUnico
{
    /**
     * Claims the rows of $filas (a SELECT of the ones nobody has been told about, with their id) and stamps each one in
     * $marca, in their order. The claim is the stamp: the UPDATE only takes a row whose stamp is still empty and the
     * count of rows it changed decides, so two runs that overlap never announce the same one twice.
     *
     * @param literal-string $tabla
     * @param literal-string $marca the column that says when it was announced
     * @param literal-string $filas
     * @return list<array<string, mixed>> the rows this call claimed
     */
    private function reclamarSinAvisar(string $tabla, string $marca, string $filas, ?int $ahora): array
    {
        return $this->db->transaction(fn(): array => array_values(array_filter(
            $this->db->fetchAll($filas),
            fn(array $fila): bool => $this->db->execute("UPDATE {$tabla} SET {$marca} = ? WHERE id = ? AND {$marca} IS NULL", [Tiempo::marca($ahora), $fila['id']]) === 1
        )));
    }
}
