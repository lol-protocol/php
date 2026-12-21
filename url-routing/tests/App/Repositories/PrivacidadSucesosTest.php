<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Repositories\Genealogy\GrupoRepository;
use App\Repositories\Genealogy\LugarRepository;
use App\Repositories\Genealogy\OrganizacionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\RegistroRepository;
use App\Repositories\Genealogy\SucesoRepository;
use App\Support\Dominio\GedcomExporter;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;
use Tests\Support\TestDatabases;

/**
 * Events, chronologies, records, organizations, places, surnames, trees and GEDCOM around living people; see PrivacidadRepositoriesTest.
 */
class PrivacidadSucesosTest extends PruebaDePrivacidad
{
    // --- events and records ------------------------------------------------------------------

    #[DataProvider('drivers')]
    public function testAnEventWithALivingParticipantDoesNotExist(string $driver): void
    {
        $repo = new SucesoRepository($this->db($driver), self::publica());

        $this->assertNull($repo->find(412000007), 'the birth of Juan');
        $this->assertNull($repo->find(412000010), 'the birth of Carlos');
        $this->assertSame('matrimonio', $repo->find(412000006)['tipo'], 'Antonio and Carmen married long ago');
        $this->assertEqualsCanonicalizing(
            [412000001, 412000002, 412000003, 412000004, 412000005, 412000006, 412000012, 412000013],
            self::ids($repo->buscar(''))
        );
        $this->assertSame([], $repo->buscar('1952'), 'nor can it be found by what it says');
    }

    #[DataProvider('drivers')]
    public function testAnEventSharedWithAPersonWhoLivesIsHiddenFromTheDeceasedToo(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $this->suceso($db, 412999001, 'bautizo', '1990-01-01', [self::ANTONIO, self::CARLOS]);
        $repo = new PersonaRepository($db, self::publica());

        $eventos = array_column($repo->cronologia(self::ANTONIO), 'id');

        $this->assertNotContains(412999001, array_map('intval', $eventos));
        $this->assertContains(412000013, array_map('intval', $eventos), 'his own death stays');
        $this->assertContains(412999001, array_map('intval', array_column((new PersonaRepository($db, Privacidad::propietario()))->cronologia(self::ANTONIO), 'id')));
    }

    #[DataProvider('drivers')]
    public function testACronologiaOfALivingPersonaIsEmpty(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), self::publica());

        foreach (self::VIVAS as $id) {
            $this->assertSame([], $repo->cronologia($id), (string)$id);
        }
        $this->assertCount(4, $repo->cronologia(self::ANTONIO));
    }

    /** A record's title and source usually name the person it documents. */
    #[DataProvider('drivers')]
    public function testARecordThatDocumentsALivingPersonDoesNotExist(string $driver): void
    {
        $db = $this->db($driver);
        $repo = new RegistroRepository($db, self::publica());

        $this->assertNull($repo->find(81372001), 'the baptism of Juan');
        $this->assertSame('acta', $repo->find(81372002)['tipo']);
        $this->assertEqualsCanonicalizing([81372002, 81372003], self::ids($repo->buscar('')));
        $this->assertSame([], $repo->buscar('Juan'));
        $this->assertSame([], (new SucesoRepository($db, self::publica()))->registros(412000007));
        $this->assertSame([81372002], self::ids((new SucesoRepository($db, self::publica()))->registros(412000006)));
    }

    #[DataProvider('drivers')]
    public function testOrganizationsListNeitherLivingMembersNorHiddenRecords(string $driver): void
    {
        $repo = new OrganizacionRepository($this->db($driver), self::publica());

        $this->assertSame([], $repo->miembros(10232), 'Juan and Elena are its only members');
        $this->assertSame([], $repo->registros(10232), 'its only record is the baptism of Juan');
        $this->assertSame([81372002], self::ids($repo->registros(10231)));
    }

    // --- places, surnames, trees -----------------------------------------------------------------

    #[DataProvider('drivers')]
    public function testPlacesLeaveOutLivingPeopleAndTheirEvents(string $driver): void
    {
        $repo = new LugarRepository($this->db($driver), self::publica());

        $this->assertSame([self::CARMEN], self::ids($repo->personas('mx/jal/gdl')), 'Juan and Elena were born here too');
        $this->assertSame([], $repo->personas('mx/jal/tlq'), 'Rosa was born in Tlaquepaque');
        $this->assertEqualsCanonicalizing(
            [412000004, 412000005, 412000006, 412000013],
            self::ids($repo->sucesos('mx/jal'))
        );
    }

    #[DataProvider('drivers')]
    public function testSurnamePagesCountOnlyPeopleWhoAreVisible(string $driver): void
    {
        $repo = new GrupoRepository($this->db($driver), self::publica());

        $this->assertSame(2, (int)$repo->find(582317)['total_personas'], 'José and Antonio');
        $this->assertEqualsCanonicalizing([self::JOSE, self::ANTONIO], self::ids($repo->red(582317)));
        $this->assertSame(['es/ast/ovi' => 2], array_map('intval', array_column($repo->dispersion(582317), 'total', 'lugar_ruta')));
    }

    #[DataProvider('drivers')]
    public function testATreeKeepsItsHiddenPeopleSoItKeepsItsShape(string $driver): void
    {
        $filas = (new ColeccionRepository($this->db($driver), self::publica()))->personas(1048293);

        $this->assertCount(9, $filas);
        $this->assertSame(self::VIVAS, array_slice(self::ids($filas), -5), 'hidden people last, in id order');
        $this->assertSame(array_fill(0, 5, Privacidad::NOMBRE_OCULTO), array_slice(array_column($filas, 'nombres'), -5));
        $this->assertSame(array_fill(0, 4, false), array_slice(array_column($filas, 'oculta'), 0, 4));
        $carlos = array_column($filas, null, 'id')[self::CARLOS];
        $this->assertSame(self::JUAN, (int)$carlos['padre_id']);
    }

    /** The GEDCOM leaves the site entirely: it must carry nothing about the living but the shape of the tree. */
    #[DataProvider('drivers')]
    public function testTheGedcomOfAVisitorCarriesNothingAboutLivingPeople(string $driver): void
    {
        $personas = (new ColeccionRepository($this->db($driver), self::publica()))->personasParaExportar(1048293);
        $gedcom = (new GedcomExporter())->export($personas, 'Familia García');

        foreach (['Carlos', 'Lucía', 'Juan', 'Rosa', 'Elena', 'García Martínez', 'Martínez Soto', '1952', '1955', '1925', '1928', '1929', 'Tlaquepaque'] as $dato) {
            $this->assertStringNotContainsString($dato, $gedcom, $dato);
        }
        $this->assertSame(9, substr_count($gedcom, ' INDI'));
        $this->assertSame(5, substr_count($gedcom, '1 NAME ' . Privacidad::NOMBRE_OCULTO));
        $this->assertStringContainsString('1 NAME José /García Álvarez/', $gedcom);
        $this->assertStringContainsString('2 DATE 20 JAN 1898', $gedcom);

        preg_match_all('/^\d (?:FAMS|FAMC|HUSB|WIFE|CHIL) (@\w+@)/m', $gedcom, $usados);
        preg_match_all('/^0 (@\w+@) /m', $gedcom, $definidos);
        $this->assertSame([], array_values(array_diff(array_unique($usados[1]), $definidos[1])), 'every pointer resolves');
    }
}
