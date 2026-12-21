<?php

namespace PhoneDirectory;

/** Los tipos lógicos de columna (id, string, text, int, country, datetime) y su SQL en cada motor. */
final class ColumnTypes
{
    private const TYPES = [
        'sqlite' => [
            'id' => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'datetime' => 'DATETIME',
        ],
        'mysql' => [
            'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
            // TIMESTAMP only spans 1970-2038; historical directories go back to the 1870s.
            'datetime' => 'DATETIME',
        ],
        'pgsql' => [
            'id' => 'SERIAL PRIMARY KEY',
            'datetime' => 'TIMESTAMP',
        ],
    ];

    private const COMMON_TYPES = [
        // MySQL cannot index TEXT without a prefix length, so indexed text columns are VARCHAR.
        'string' => 'VARCHAR(255)',
        'text' => 'TEXT',
        'int' => 'INTEGER',
        'country' => 'VARCHAR(2)',
    ];

    public static function supports(string $driver): bool
    {
        return isset(self::TYPES[$driver]);
    }

    /** El SQL de un tipo lógico en un motor (sqlite, mysql o pgsql). */
    public static function sql(string $driver, string $type): string
    {
        return self::TYPES[$driver][$type] ?? self::COMMON_TYPES[$type]
            ?? throw new \InvalidArgumentException("Unknown column type: {$type}");
    }
}
