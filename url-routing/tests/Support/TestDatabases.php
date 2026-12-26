<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;

/**
 * Migrated + seeded databases for tests, on every engine available:
 * SQLite (in memory) always, PostgreSQL when TEST_PG_DSN is set (CI sets it;
 * locally, point it at any database the TEST_PG_USER can create schemas in).
 * Each PostgreSQL run gets its own throwaway schema.
 */
final class TestDatabases
{
    /** @var array<string, Database> */
    private static array $cache = [];

    /** @return array<string, array{string}> PHPUnit data provider rows */
    public static function drivers(): array
    {
        $drivers = ['sqlite' => ['sqlite']];
        if (getenv('TEST_PG_DSN')) {
            $drivers['pgsql'] = ['pgsql'];
        }
        return $drivers;
    }

    /** Shared, read-only fixture: migrated and seeded once per process. */
    public static function seeded(string $driver, string $site): Database
    {
        return self::$cache["{$driver}:{$site}"] ??= self::fresh($driver, $site, seed: true);
    }

    /** A new, isolated database — use when the test writes. */
    public static function fresh(string $driver, string $site, bool $seed = false): Database
    {
        $db = match ($driver) {
            'sqlite' => new Database('sqlite::memory:'),
            'pgsql' => self::postgres(),
            default => throw new \InvalidArgumentException($driver),
        };

        return self::preparar($db, $site, $seed);
    }

    /** The site's database in a SQLite file, migrated and seeded: for the tests that open it from another process. */
    public static function enArchivo(string $archivo, string $site): Database
    {
        return self::preparar(new Database("sqlite:{$archivo}"), $site, seed: true);
    }

    private static function preparar(Database $db, string $site, bool $seed): Database
    {
        $migrator = Migrator::delSitio($db, $site);
        $migrator->migrar();
        if ($seed) {
            $migrator->sembrar();
        }

        return $db;
    }

    private static function postgres(): Database
    {
        $db = new Database(
            (string)getenv('TEST_PG_DSN'),
            (string)getenv('TEST_PG_USER'),
            (string)getenv('TEST_PG_PASSWORD'),
        );

        $schema = 'test_' . getmypid() . '_' . bin2hex(random_bytes(4));
        $db->ejecutar("CREATE SCHEMA {$schema}");
        $db->ejecutar("SET search_path TO {$schema}");
        self::borrarAlTerminar($schema);

        return $db;
    }

    /**
     * Drops the schemas at the end of the run, from one connection of its own. The closure must not hold the
     * test's $db: it would keep every connection open until the end, and the suite (a PostgreSQL data set per
     * test) runs out of the server's connections.
     */
    private static function borrarAlTerminar(string $schema): void
    {
        static $pendientes = [];
        if ($pendientes === []) {
            register_shutdown_function(static function () use (&$pendientes): void {
                $db = new Database((string)getenv('TEST_PG_DSN'), (string)getenv('TEST_PG_USER'), (string)getenv('TEST_PG_PASSWORD'));
                foreach ($pendientes as $esquema) {
                    $db->ejecutar("DROP SCHEMA {$esquema} CASCADE");
                }
            });
        }
        $pendientes[] = $schema;
    }
}
