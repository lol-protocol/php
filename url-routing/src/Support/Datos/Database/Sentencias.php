<?php

declare(strict_types=1);

namespace App\Support\Datos\Database;

/** The SQL of the simple writes and of the next number, with names checked: values are bound, names cannot be. */
final class Sentencias
{
    /**
     * @param array<string, mixed> $data
     * @return array{0: string, 1: list<mixed>} SQL and the values to bind
     */
    public static function insertar(string $table, array $data): array
    {
        self::identificadores($table, $data);
        if ($data === []) {
            throw new \InvalidArgumentException('Nothing to insert');
        }
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        return ["INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})", array_values($data)];
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $where
     * @return array{0: string, 1: list<mixed>}
     */
    public static function actualizar(string $table, array $data, array $where): array
    {
        self::identificadores($table, $data, $where);
        if ($data === [] || $where === []) {
            throw new \InvalidArgumentException('Update needs both data and a WHERE clause');
        }
        $set = implode(', ', array_map(static fn($c) => "{$c} = ?", array_keys($data)));

        return ["UPDATE {$table} SET {$set} WHERE " . self::condicion($where), array_merge(array_values($data), array_values($where))];
    }

    /**
     * @param array<string, mixed> $where
     * @return array{0: string, 1: list<mixed>}
     */
    public static function borrar(string $table, array $where): array
    {
        self::identificadores($table, $where);
        if ($where === []) {
            throw new \InvalidArgumentException('Refusing to delete without a WHERE clause');
        }

        return ["DELETE FROM {$table} WHERE " . self::condicion($where), array_values($where)];
    }

    /**
     * The query for the next number of $columna in $tabla (MAX + 1, 1 for an empty table), among the rows where
     * every $donde column (column => value) matches.
     *
     * @param array<string, int|string> $donde
     * @return array{0: string, 1: list<mixed>}
     */
    public static function siguienteNumero(string $tabla, string $columna, array $donde): array
    {
        self::identificadores($tabla, [$columna => 1], $donde);
        $sql = "SELECT COALESCE(MAX({$columna}), 0) + 1 FROM {$tabla}";

        return [$donde === [] ? $sql : $sql . ' WHERE ' . self::condicion($donde), array_values($donde)];
    }

    /** @param array<string, mixed> $where */
    private static function condicion(array $where): string
    {
        return implode(' AND ', array_map(static fn($c) => "{$c} = ?", array_keys($where)));
    }

    /**
     * Values are bound as parameters, but table and column names can't be: they're interpolated into the SQL. Reject
     * anything that isn't a plain identifier so a caller passing request data (e.g. $_POST) as $data can't inject SQL
     * through the array keys.
     *
     * @param array<string, mixed> ...$columnSets
     */
    private static function identificadores(string $table, array ...$columnSets): void
    {
        $names = [$table];
        foreach ($columnSets as $set) {
            foreach (array_keys($set) as $column) {
                $names[] = (string)$column;
            }
        }
        foreach ($names as $name) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*\z/', $name) !== 1) {
                throw new \InvalidArgumentException("Invalid SQL identifier: {$name}");
            }
        }
    }
}
