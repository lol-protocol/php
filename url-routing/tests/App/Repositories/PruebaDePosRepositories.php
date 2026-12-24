<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\POS\OrdenRepository;
use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas de los repositorios del POS: los productos de la demo, los dos motores y cómo se lee una lista de ids. */
abstract class PruebaDePosRepositories extends TestCase
{
    protected const CAMISETA = 81372047;
    protected const SUDADERA = 81372048;
    protected const GORRA = 81372049;
    protected const DESCONTINUADA = 81372050;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected function db(string $driver): Database
    {
        return TestDatabases::seeded($driver, 'pos');
    }

    /** @return array{Database, OrdenRepository, array{id: int, codigo: int|string}} una base propia, su repositorio y una orden recién creada */
    protected function conUnaOrden(string $driver): array
    {
        $db = TestDatabases::fresh($driver, 'pos', seed: true);
        $repo = new OrdenRepository($db);

        return [$db, $repo, $repo->crear(['CAM-AZ-M' => 1], 'Calle Prueba 123, Ciudad', 1)];
    }

    /** @return list<int> */
    protected static function ids(array $rows): array
    {
        return array_map(static fn(array $r) => (int)$r['id'], $rows);
    }
}
