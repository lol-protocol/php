<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas de los repositorios de genealogía: las personas de la demo, los dos motores y cómo se lee una lista de ids. */
abstract class PruebaDeGenealogyRepositories extends TestCase
{
    protected const JOSE = 6128473101;
    protected const ANTONIO = 6128473103;
    protected const JUAN = 6128473105;
    protected const ROSA = 6128473106;
    protected const CARLOS = 6128473108;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected function db(string $driver): Database
    {
        return TestDatabases::seeded($driver, 'genealogy');
    }

    /** @return list<int> */
    protected static function ids(array $rows): array
    {
        return array_map(static fn(array $r) => (int)$r['id'], $rows);
    }
}
