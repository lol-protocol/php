<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\EnCadaMotor;
use Tests\Support\TestDatabases;

/** Poner personas en una colección, quitarlas y listar a quién se puede agregar, en los dos motores. */
final class ColeccionComposicionTest extends TestCase
{
    use EnCadaMotor;

    private const COLECCION = 1048294;

    #[DataProvider('drivers')]
    public function testAddsAndRemovesOnlyWhatChanges(string $driver): void
    {
        $repo = new ColeccionRepository(TestDatabases::fresh($driver, 'genealogy', seed: true), Privacidad::propietario());

        $this->assertSame(1, $repo->agregar(self::COLECCION, [6128473101, 6128473105, 6128470000]), 'one is in it and one does not exist');
        $this->assertSame(0, $repo->agregar(self::COLECCION, []));
        $this->assertSame(0, $repo->agregar(9999999, [6128473101]), 'no such collection');
        $this->assertCount(4, $repo->personas(self::COLECCION));

        $this->assertSame(1, $repo->quitar(self::COLECCION, [6128473101, 6128473102]));
        $this->assertSame(0, $repo->quitar(self::COLECCION, []));
        $this->assertCount(3, $repo->personas(self::COLECCION));
        $this->assertCount(9, $repo->personas(1048293), 'the other tree keeps hers');
    }

    #[DataProvider('drivers')]
    public function testOffersTheLooseOnesOrWhoeverMatches(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new PersonaRepository($db, Privacidad::propietario());
        $this->assertSame([], $repo->paraAgregar(self::COLECCION, '', 50));

        $db->ejecutar('DELETE FROM coleccion_personas WHERE persona_id = 6128473110');
        $this->assertSame([6128473110], array_map(intval(...), array_column($repo->paraAgregar(1048293, '', 50), 'id')));

        $ids = array_map(intval(...), array_column($repo->paraAgregar(self::COLECCION, 'josé garcia', 50), 'id'));
        $this->assertContains(6128473101, $ids);
        $this->assertNotContains(6128473105, $ids);
        $this->assertCount(1, $repo->paraAgregar(self::COLECCION, 'a', 1));
    }
}
