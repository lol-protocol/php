<?php

declare(strict_types=1);

namespace App\Repositories\Base;

use App\Support\Nucleo\Tiempo;

/**
 * Handling each row once, however many runs overlap: what bin/pedidos-retiro.php and bin/solicitudes.php mail as «new», and
 * what they erase.
 *
 * Part of a repository that extends App\Repositories\Repository (its $this->db): it only holds the methods.
 */
trait AvisoUnico
{
    /**
     * Claims the rows of $filas (a SELECT of the ones nobody has been told about, with their id) and stamps each one in
     * $marca, in their order. The claim is the stamp (see selladas()), so two runs that overlap never announce the
     * same one twice.
     *
     * @param literal-string $tabla
     * @param literal-string $marca the column that says when it was announced
     * @param literal-string $filas
     * @return list<array<string, mixed>> the rows this call claimed
     */
    private function reclamarSinAvisar(string $tabla, string $marca, string $filas, ?int $ahora): array
    {
        return $this->db->transaction(fn(): array => $this->selladas(
            $this->db->fetchAll($filas),
            "UPDATE {$tabla} SET {$marca} = ? WHERE id = ? AND {$marca} IS NULL",
            $ahora
        ));
    }

    /**
     * Of $filas (rows with their id), the ones $update really changed. $update takes the stamp and the id, and its WHERE
     * asks for the stamp to be still empty: a row another run stamped first is left out.
     *
     * @param list<array<string, mixed>> $filas
     * @param literal-string $update
     * @return list<array<string, mixed>>
     */
    private function selladas(array $filas, string $update, ?int $ahora): array
    {
        return array_values(array_filter(
            $filas,
            fn(array $fila): bool => $this->db->execute($update, [Tiempo::marca($ahora), $fila['id']]) === 1
        ));
    }
}
