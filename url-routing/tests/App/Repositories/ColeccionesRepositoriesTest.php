<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Repositories\Genealogy\RegistroRepository;
use App\Repositories\Genealogy\SucesoRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** Repositorios de genealogía: sucesos, registros y colecciones (la privada solo la ve el propietario). */
final class ColeccionesRepositoriesTest extends PruebaDeGenealogyRepositories
{

    #[DataProvider('drivers')]
    public function testSucesoWithParticipantsAndRecords(string $driver): void
    {
        $repo = new SucesoRepository($this->db($driver), Privacidad::propietario());

        $this->assertSame('matrimonio', $repo->find(412000006)['tipo']);
        $this->assertEqualsCanonicalizing([self::ANTONIO, 6128473104], self::ids($repo->participantes(412000006)));
        $this->assertSame([81372002], self::ids($repo->registros(412000006)));
    }

    #[DataProvider('drivers')]
    public function testRegistroWithSourceAndEvents(string $driver): void
    {
        $repo = new RegistroRepository($this->db($driver), Privacidad::propietario());
        $registro = $repo->find(81372001);

        $this->assertSame('Parroquia de San José de Analco', $registro['organizacion_nombre']);
        $this->assertStringContainsString('foja 112', $registro['fuente']);
        $this->assertSame([412000007], self::ids($repo->sucesos(81372001)));
    }

    #[DataProvider('drivers')]
    public function testColeccionNormalisesBooleanAcrossEngines(string $driver): void
    {
        $repo = new ColeccionRepository($this->db($driver), Privacidad::propietario());

        $this->assertTrue($repo->find(1048293)['publica']);
        $this->assertFalse($repo->find(1048294)['publica']);
        $this->assertSame(9, (int)$repo->find(1048293)['total_personas']);
    }

    #[DataProvider('drivers')]
    public function testSearchLeavesPrivateColeccionesOutByDefault(string $driver): void
    {
        $repo = new ColeccionRepository($this->db($driver), Privacidad::propietario());

        $this->assertSame([1048293], self::ids($repo->buscar('')));
        $this->assertSame([], self::ids($repo->buscar('Borrador')), 'a private tree must not turn up even when named exactly');
    }

    #[DataProvider('drivers')]
    public function testSearchIncludesPrivateColeccionesForTheOwner(string $driver): void
    {
        $repo = new ColeccionRepository($this->db($driver), Privacidad::propietario());

        $this->assertEqualsCanonicalizing([1048293, 1048294], self::ids($repo->buscar('', incluirPrivadas: true)));
        $this->assertSame([1048294], self::ids($repo->buscar('Borrador', incluirPrivadas: true)));
        $this->assertSame([1048294], self::ids($repo->deUsuario(2)));
    }
}
