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
        $foundRows = str_starts_with($dsn, 'mysql:') ? self::mysqlFoundRowsAttribute() : null;
        if ($foundRows !== null) {
            $options[$foundRows] = true;
        }

        try {
            return new \PDO($dsn, $username, $password, $options);
        } catch (\PDOException $e) {
            throw new DatabaseException("Database connection failed: {$e->getMessage()}");
        }
    }

    /**
     * The PDO option that makes MySQL count the rows a statement matched, not only those it changed; null when
     * pdo_mysql is not loaded. PHP 8.4 moved it to Pdo\Mysql and PHP 8.5 deprecates the old name on PDO, so the
     * new one is read first and the old one only where the new does not exist (PHP 8.1 to 8.3).
     */
    public static function mysqlFoundRowsAttribute(): ?int
    {
        return self::integerConstant('Pdo\\Mysql::ATTR_FOUND_ROWS') ?? self::integerConstant('PDO::MYSQL_ATTR_FOUND_ROWS');
    }

    /** The integer value of the constant called $name, or null if it does not exist. */
    private static function integerConstant(string $name): ?int
    {
        if (!defined($name)) {
            return null;
        }

        $value = filter_var(constant($name), FILTER_VALIDATE_INT);

        return $value === false ? null : $value;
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
