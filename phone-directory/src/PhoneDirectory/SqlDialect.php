<?php

namespace PhoneDirectory;

use PhoneDirectory\Exception\DatabaseException;

/**
 * The SQL that differs between SQLite, MySQL/MariaDB and PostgreSQL.
 *
 * Columns are declared with a logical type (id, string, text, int, country, datetime)
 * followed by optional modifiers, e.g. ['string', 'NOT NULL'].
 *
 * @phpstan-type ColumnSpec array{0: string, 1?: string}
 */
final class SqlDialect
{
    use SchemaBuilding;

    private \PDO $pdo;
    private string $driver;

    public function __construct(\PDO $pdo)
    {
        $driver = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        if (!is_string($driver) || !ColumnTypes::supports($driver)) {
            throw new \InvalidArgumentException('Unsupported database driver: ' . (is_string($driver) ? $driver : get_debug_type($driver)));
        }

        $this->pdo = $pdo;
        $this->driver = $driver;
    }

    public static function connect(string $dsn, ?string $username = null, ?string $password = null): \PDO
    {
        $options = [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION];

        // MySQL otherwise reports only rows whose values changed, so re-saving an unchanged record would look like a failed update.
        if (str_starts_with($dsn, 'mysql:') && defined('PDO::MYSQL_ATTR_FOUND_ROWS')) {
            $options[\PDO::MYSQL_ATTR_FOUND_ROWS] = true;
        }

        try {
            return new \PDO($dsn, $username, $password, $options);
        } catch (\PDOException $e) {
            throw new DatabaseException("Database connection failed: {$e->getMessage()}");
        }
    }

    public function getDriver(): string
    {
        return $this->driver;
    }

    /** SQL condition for a case-insensitive "contains" match; bind the value from containsValue(). */
    public function containsCondition(string $column, string $parameter): string
    {
        return "LOWER({$column}) LIKE {$parameter} ESCAPE '!'";
    }

    public function containsValue(string $text): string
    {
        return '%' . strtr(mb_strtolower($text, 'UTF-8'), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }
}
