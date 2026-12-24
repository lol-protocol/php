<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Nucleo\Database;
use PDO;
use PDOStatement;

/**
 * La conexion de un repositorio y las formas de leer una consulta con parametros: prepare() + execute() + fetch*()
 * estaban escritos a mano en cada uno. El SQL sigue entero en quien lo usa. Una consulta que necesita
 * un parametro con tipo (bindValue con PDO::PARAM_INT) o que ejecuta varias veces la misma sentencia usa $this->db.
 */
trait Consultas
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** @param array<string, mixed> $params */
    private function ejecutar(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }

    /**
     * Todas las filas.
     *
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    private function filas(string $sql, array $params = []): array
    {
        return $this->ejecutar($sql, $params)->fetchAll();
    }

    /**
     * La primera fila, o null si no hay ninguna.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    private function fila(string $sql, array $params = []): ?array
    {
        $fila = $this->ejecutar($sql, $params)->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * La primera columna de la primera fila, o null si no hay ninguna.
     *
     * @param array<string, mixed> $params
     */
    private function valor(string $sql, array $params = []): mixed
    {
        $valor = $this->ejecutar($sql, $params)->fetchColumn();

        return $valor === false ? null : $valor;
    }
}
