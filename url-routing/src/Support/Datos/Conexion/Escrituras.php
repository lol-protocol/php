<?php

declare(strict_types=1);

namespace App\Support\Datos\Conexion;

use App\Support\Datos\Database\Sentencias;

/**
 * insert, update and delete by column.
 *
 * Part of App\Support\Datos\Database (its constants and state): it only holds the methods.
 */
trait Escrituras
{
    /**
     * @param array<string, mixed> $data
     */
    public function insertar(string $table, array $data): void
    {
        $this->ejecutar(...Sentencias::insertar($table, $data));
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $where
     */
    public function actualizar(string $table, array $data, array $where): int
    {
        return $this->ejecutar(...Sentencias::actualizar($table, $data, $where));
    }

    /**
     * @param array<string, mixed> $where
     */
    public function borrar(string $table, array $where): int
    {
        return $this->ejecutar(...Sentencias::borrar($table, $where));
    }
}
