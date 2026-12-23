<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\GrupoRepository;
use App\Repositories\Repository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeBusquedaSinAcentos;
use Tests\Support\TestDatabases;

/**
 * The search finds a name without accents or capitals, and plain ASCII stays the same in the database.
 */
class BusquedaSinAcentosTest extends PruebaDeBusquedaSinAcentos
{
    #[DataProvider('drivers')]
    public function testLaBusquedaEncuentraSinAcentosNiMayusculas(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        foreach (self::APELLIDOS as $id => $apellido) {
            $db->execute('INSERT INTO grupos (id, apellido) VALUES (?, ?)', [$id, $apellido]);
        }
        $repo = new GrupoRepository($db);

        foreach (self::busquedas() as $nombre => [$texto, $esperados]) {
            $ids = array_map(static fn(array $fila): int => (int)$fila['id'], $repo->buscar($texto));
            sort($ids);

            $this->assertSame($esperados, $ids, "{$driver}: {$nombre} ({$texto})");
        }
    }

    // --- the map itself ------------------------------------------------------------------------

    public function testUnTextoASCIIQuedaIgualEnLaBaseDeDatos(): void
    {
        $db = TestDatabases::fresh('sqlite', 'genealogy');
        $db->execute('INSERT INTO grupos (id, apellido) VALUES (100001, ?)', ['Kowalski Smith-Jones']);

        $expresion = (new \ReflectionMethod(Repository::class, 'sinAcentos'))->invoke(null, 'apellido');

        $this->assertSame('kowalski smith-jones', $db->fetchValue("SELECT {$expresion} FROM grupos WHERE id = 100001"));
    }
}
