<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;

/** Every engine the tests run on (SQLite, and PostgreSQL, MySQL and MariaDB when the CI provides them), and what the tests of CrossDatabase share. */
abstract class CrossDatabaseCase extends TestCase
{
    public static function databases(): array
    {
        $databases = [
            'sqlite' => ['sqlite:' . sys_get_temp_dir() . '/phonedir_cross_test.sqlite', null, null],
        ];

        if ($dsn = getenv('PHONEDIR_PGSQL_DSN')) {
            $databases['pgsql'] = [$dsn, null, null];
        }

        if ($dsn = getenv('PHONEDIR_MYSQL_DSN')) {
            $databases['mysql'] = [$dsn, getenv('PHONEDIR_MYSQL_USER') ?: null, getenv('PHONEDIR_MYSQL_PASSWORD') ?: null];
        }

        return $databases;
    }

    protected function rawConnection(string $dsn, ?string $user, ?string $password): \PDO
    {
        $pdo = new \PDO($dsn, $user, $password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('DROP TABLE IF EXISTS phone_directory');
        $pdo->exec('DROP TABLE IF EXISTS juridical_entities');

        return $pdo;
    }
}
