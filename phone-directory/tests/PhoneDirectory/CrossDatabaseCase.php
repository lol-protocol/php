<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;

/** Every engine the tests run on (SQLite, and PostgreSQL, MySQL and MariaDB when the CI provides them), and what the tests of CrossDatabase share. */
abstract class CrossDatabaseCase extends TestCase
{
    use TestDatabases;

    public static function databases(): array
    {
        $databases = ['sqlite' => ['sqlite:' . self::sqliteFile(), null, null]];

        if ($dsn = getenv('PHONEDIR_PGSQL_DSN')) {
            $databases['pgsql'] = [$dsn, null, null];
        }

        if ($dsn = getenv('PHONEDIR_MYSQL_DSN')) {
            $databases['mysql'] = [$dsn, getenv('PHONEDIR_MYSQL_USER') ?: null, getenv('PHONEDIR_MYSQL_PASSWORD') ?: null];
        }

        return $databases;
    }

    /** One file for each run of PHPUnit, deleted when it ends: with a fixed name, two runs at once dropped each other's tables. */
    private static function sqliteFile(): string
    {
        static $file = null;
        if ($file === null) {
            $file = sys_get_temp_dir() . '/phonedir_cross_' . bin2hex(random_bytes(8)) . '.sqlite';
            register_shutdown_function(static fn() => file_exists($file) && unlink($file));
        }

        return $file;
    }
}
