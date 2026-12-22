<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\LugarRepository;
use App\Repositories\Genealogy\OrganizacionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\RegistroRepository;
use App\Repositories\Genealogy\SucesoRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** Lo privado fuera de la búsqueda, los lugares, los eventos y los registros de un visitante. */
final class PrivadasBusquedaRepositoriesTest extends PruebaDePrivadasRepositories
{

    #[DataProvider('drivers')]
    public function testSearchNeverFindsHim(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), self::visita());

        foreach (['manuel', 'Ruiz Cano', 'cano', 'persona privada'] as $q) {
            $this->assertSame([], $repo->buscar($q), $q);
        }
        $this->assertNotContains(self::MANUEL, self::ids($repo->buscar('')));
        $this->assertContains(self::MANUEL, self::ids((new PersonaRepository($this->db($driver), Privacidad::propietario()))->buscar('manuel')));
    }

    #[DataProvider('drivers')]
    public function testPlacesAndOrganizationsListNothingAboutHim(string $driver): void
    {
        $db = $this->db($driver);

        $this->assertSame([], self::ids((new OrganizacionRepository($db, self::visita()))->miembros(10232)), 'Juan and Elena are living; Manuel is private');
        $this->assertNotContains(self::MANUEL, self::ids((new LugarRepository($db, self::visita()))->personas('es/ast/ovi')));
        $this->assertContains(self::MANUEL, self::ids((new LugarRepository($db, Privacidad::propietario()))->personas('es/ast/ovi')));
    }

    #[DataProvider('drivers')]
    public function testHisEventsDoNotExistForAVisitor(string $driver): void
    {
        $repo = new SucesoRepository($this->db($driver), self::visita());

        $this->assertNull($repo->find(412000014), 'his birth');
        $this->assertNull($repo->find(412000015), 'his death');
        $this->assertNull($repo->find(412000016), 'the trip Antonio made with him');
        $this->assertSame([], $repo->buscar('padrino'), 'nor can they be found by what they say');
    }

    /** Antonio keeps his own events; the one he shared with a private persona is hidden from his timeline. */
    #[DataProvider('drivers')]
    public function testAnEventSharedWithAPrivatePersonaLeavesTheCronologiaOfTheOther(string $driver): void
    {
        $db = $this->db($driver);
        $visitante = array_map('intval', array_column((new PersonaRepository($db, self::visita()))->cronologia(self::ANTONIO), 'id'));
        $dueno = array_map('intval', array_column((new PersonaRepository($db, Privacidad::propietario()))->cronologia(self::ANTONIO), 'id'));

        $this->assertNotContains(412000016, $visitante);
        $this->assertContains(412000013, $visitante, 'his own death stays');
        $this->assertContains(412000016, $dueno);
    }

    #[DataProvider('drivers')]
    public function testHisCronologiaIsEmptyForAVisitor(string $driver): void
    {
        $this->assertSame([], (new PersonaRepository($this->db($driver), self::visita()))->cronologia(self::MANUEL));
    }

    #[DataProvider('drivers')]
    public function testARecordThatDocumentsHimDoesNotExist(string $driver): void
    {
        $db = $this->db($driver);
        $visita = new RegistroRepository($db, self::visita());

        $this->assertNull($visita->find(81372004));
        $this->assertSame([], $visita->buscar('Manuel'));
        $this->assertNotContains(81372004, self::ids($visita->buscar('')));
        $this->assertSame(81372004, (int)(new RegistroRepository($db, Privacidad::propietario()))->find(81372004)['id']);
        $this->assertSame([], (new SucesoRepository($db, self::visita()))->registros(412000015));
    }
}
