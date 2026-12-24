<?php

namespace PhoneDirectory;

use PhoneDirectory\Exception\DatabaseException;

/**
 * Crear la tabla y sus índices, y completar una tabla vieja con las columnas que le faltan. Lo usa SqlDialect, que
 * aporta `$pdo` y `$driver`.
 *
 * @phpstan-import-type ColumnSpec from SqlDialect
 */
trait SchemaBuilding
{
    /**
     * Creates the table if needed, adds any of $addedColumns an existing table lacks, and builds the indexes.
     *
     * @param array<string, ColumnSpec> $baseColumns
     * @param array<string, ColumnSpec> $addedColumns
     * @param list<string> $indexedColumns
     */
    public function ensureTable(string $table, array $baseColumns, array $addedColumns, array $indexedColumns): void
    {
        $definitions = [];
        foreach ($baseColumns as $column => $spec) {
            $definitions[] = "{$column} {$this->columnDefinition($spec)}";
        }
        $tableOptions = $this->driver === 'mysql' ? ' DEFAULT CHARSET=utf8mb4' : '';
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS {$table} (\n    " . implode(",\n    ", $definitions) . "\n){$tableOptions}");

        $existing = $this->existingColumns($table);
        foreach ($addedColumns as $column => $spec) {
            if (!in_array($column, $existing, true)) {
                $this->pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$this->columnDefinition($spec)}");
            }
        }

        // Index names are database-wide, so they carry the table name.
        foreach ($indexedColumns as $column) {
            $this->createIndex($table, "idx_{$table}_{$column}", $column);
        }
    }

    /** @param ColumnSpec $spec */
    private function columnDefinition(array $spec): string
    {
        [$type, $modifiers] = $spec + [1 => ''];

        return trim(ColumnTypes::sql($this->driver, $type) . " {$modifiers}");
    }

    /** @return list<string> */
    private function existingColumns(string $table): array
    {
        $stmt = $this->pdo->query("SELECT * FROM {$table} LIMIT 0")
            ?: throw new \RuntimeException("Could not read the columns of {$table}");
        $columns = [];
        for ($i = 0; $i < $stmt->columnCount(); $i++) {
            $meta = $stmt->getColumnMeta($i);
            if ($meta !== false) {
                $columns[] = strtolower($meta['name']);
            }
        }

        return $columns;
    }

    private function createIndex(string $table, string $index, string $column): void
    {
        if ($this->driver !== 'mysql') {
            $this->pdo->exec("CREATE INDEX IF NOT EXISTS {$index} ON {$table}({$column})");
            return;
        }

        // MySQL has no CREATE INDEX IF NOT EXISTS.
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?'
        );
        $stmt->execute([$table, $index]);
        if ((int) $stmt->fetchColumn() === 0) {
            $this->pdo->exec("CREATE INDEX {$index} ON {$table}({$column})");
        }
    }
}
