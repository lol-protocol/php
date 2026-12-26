<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Siembra;
use Tests\Support\TestDatabases;

/** Quién cuenta como privado: no está en ninguna colección pública; basta una; publicar la colección lo muestra. */
final class PrivadasRepositoriesTest extends PruebaDePrivadasRepositories
{

    #[DataProvider('drivers')]
    public function testAPersonaOnlyInPrivateCollectionsIsHiddenAndNamedAsPrivate(string $driver): void
    {
        $manuel = (new PersonaRepository($this->db($driver), self::visita()))->find(self::MANUEL);

        $this->assertTrue($manuel['oculta']);
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $manuel['nombres']);
        $this->assertSame('', $manuel['apellidos']);
        $this->assertNull($manuel['sexo']);
        $this->assertNull($manuel['nacimiento']);
        $this->assertNull($manuel['defuncion']);
        $this->assertNull($manuel['lugar_nacimiento']);
    }

    /** She is not alive, so the mask must not say she is. */
    #[DataProvider('drivers')]
    public function testThePrivateMaskIsNotTheLivingMask(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), self::visita());

        $this->assertNotSame(Privacidad::NOMBRE_OCULTO, $repo->find(self::MANUEL)['nombres']);
        $this->assertSame(Privacidad::NOMBRE_OCULTO, $repo->find(6128473108)['nombres'], 'Carlos is still masked as living');
    }

    #[DataProvider('drivers')]
    public function testTheOwnerSeesHimWhole(string $driver): void
    {
        $manuel = (new PersonaRepository($this->db($driver), Privacidad::propietario()))->find(self::MANUEL);

        $this->assertFalse($manuel['oculta']);
        $this->assertSame('Manuel', $manuel['nombres']);
        $this->assertSame('Ruiz Cano', $manuel['apellidos']);
        $this->assertSame('1870-03-04', $manuel['nacimiento']);
        $this->assertSame('1944-08-19', $manuel['defuncion']);
    }

    /** Elena and Juan are in the private collection and in the public one: one public collection is enough. */
    #[DataProvider('drivers')]
    public function testOneOfSeveralCollectionsBeingPublicIsEnough(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar('INSERT INTO coleccion_personas (coleccion_id, persona_id) VALUES (?, ?)', [self::PRIVADA, self::ANTONIO]);
        $repo = new PersonaRepository($db, self::visita());

        $this->assertFalse($repo->find(self::ANTONIO)['oculta'], 'Antonio is in both');
        $this->assertSame('Antonio', $repo->find(self::ANTONIO)['nombres']);
    }

    /** Nobody has decided to publish her: an import that forgets the tree must not do it for them. */
    #[DataProvider('drivers')]
    public function testAPersonaInNoCollectionIsPrivateUntilSheIsInAPublicOne(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (6128473199, 'Sin', 'Colección')");
        Siembra::naceEn1850($db, 6128473199);
        $repo = new PersonaRepository($db, self::visita());
        $this->assertFalse($repo->find(6128473199)['oculta'], 'in a public tree');

        $db->ejecutar('DELETE FROM coleccion_personas WHERE persona_id = 6128473199');
        $this->assertTrue($repo->find(6128473199)['oculta']);
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $repo->find(6128473199)['nombres']);
        $this->assertSame(1, (new ColeccionRepository($db, Privacidad::propietario()))->cuantasSinArbol());
    }

    #[DataProvider('drivers')]
    public function testPublishingTheCollectionShowsHim(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar('UPDATE colecciones SET publica = ? WHERE id = ?', [true, self::PRIVADA]);

        $manuel = (new PersonaRepository($db, self::visita()))->find(self::MANUEL);

        $this->assertFalse($manuel['oculta']);
        $this->assertSame('Manuel', $manuel['nombres']);
    }

    /** The other way round: when the only public collection goes private, so does José, who is only in it. */
    #[DataProvider('drivers')]
    public function testMakingTheOnlyPublicCollectionPrivateHidesItsPeople(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar('UPDATE colecciones SET publica = ? WHERE id = ?', [false, self::PUBLICA]);
        $repo = new PersonaRepository($db, self::visita());

        $this->assertTrue($repo->find(self::JOSE)['oculta']);
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $repo->find(self::JOSE)['nombres']);
        $this->assertSame([], $repo->buscar(''), 'nobody is left to find');
    }
}
