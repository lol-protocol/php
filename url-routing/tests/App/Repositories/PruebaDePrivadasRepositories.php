<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Datos\Database;
use App\Support\Privacidad;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas de las personas solo de colecciones privadas: Manuel, sus colecciones, los dos motores y la vista del visitante. */
abstract class PruebaDePrivadasRepositories extends TestCase
{
    protected const MANUEL = 6128473110;
    protected const ANTONIO = 6128473103;
    protected const JOSE = 6128473101;

    protected const PUBLICA = 1048293;
    protected const PRIVADA = 1048294;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected static function visita(): Privacidad
    {
        return Privacidad::publica(new \DateTimeImmutable('2026-10-09'));
    }

    protected function db(string $driver): Database
    {
        return TestDatabases::seeded($driver, 'genealogy');
    }

    /** @return list<int> */
    protected static function ids(array $rows): array
    {
        return array_map(static fn(array $r): int => (int)$r['id'], $rows);
    }
}
