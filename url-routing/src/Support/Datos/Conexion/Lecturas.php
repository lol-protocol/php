<?php

declare(strict_types=1);

namespace App\Support\Datos\Conexion;

/**
 * Running a statement and reading its rows.
 *
 * Part of App\Support\Datos\Database (its constants and state): it only holds the methods.
 */
trait Lecturas
{
    /**
     * @return list<array<string, mixed>>
     * @param array<int|string, mixed> $params
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        /** @var list<array<string, mixed>> $filas */
        $filas = $this->run($sql, $params)->fetchAll();

        return $filas;
    }

    /**
     * @return array<string, mixed>|null
     * @param array<int|string, mixed> $params
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function fetchValue(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * Runs a statement and returns the number of affected rows.
     *
     * @param array<int|string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    /**
     * @param array<int|string, mixed> $params
     */
    private function run(string $sql, array $params): \PDOStatement
    {
        $stmt = $this->pdo()->prepare($sql);
        foreach (array_values($params) as $i => $value) {
            $stmt->bindValue($i + 1, $value, match (true) {
                is_int($value) => \PDO::PARAM_INT,
                is_bool($value) => \PDO::PARAM_BOOL,
                $value === null => \PDO::PARAM_NULL,
                default => \PDO::PARAM_STR,
            });
        }
        $stmt->execute();
        return $stmt;
    }
}
