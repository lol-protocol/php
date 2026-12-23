<?php

namespace PhoneDirectory\Database;

/**
 * Typed reads of the values of a database row, which PDO hands over as mixed.
 *
 * A NULL column and a missing one read the same: the default, or null in the nullable readers.
 * A value of another type than the column's (it never happens with the schema of this library) is
 * converted when it is a scalar, and read as missing when it is not.
 *
 * @phpstan-import-type Row from EntityPDODatabase
 */
final class RowValues
{
    /**
     * What PDOStatement::fetch(FETCH_ASSOC) returned, as a row; null when there was none (it returns false).
     *
     * @return Row|null
     */
    public static function fetched(mixed $fetched): ?array
    {
        if (!is_array($fetched)) {
            return null;
        }

        $row = [];
        foreach ($fetched as $column => $value) {
            $row[(string) $column] = $value;
        }

        return $row;
    }

    /** @param Row $row */
    public static function string(array $row, string $column, string $default = ''): string
    {
        return self::nullableString($row, $column) ?? $default;
    }

    /** @param Row $row */
    public static function nullableString(array $row, string $column): ?string
    {
        $value = $row[$column] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    /** @param Row $row */
    public static function int(array $row, string $column, int $default = 0): int
    {
        return self::nullableInt($row, $column) ?? $default;
    }

    /** @param Row $row */
    public static function nullableInt(array $row, string $column): ?int
    {
        $value = $row[$column] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    /** @param Row $row */
    public static function dateTime(array $row, string $column): \DateTime
    {
        return new \DateTime(self::string($row, $column, 'now'));
    }
}
