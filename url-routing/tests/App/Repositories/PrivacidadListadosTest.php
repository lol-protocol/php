<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Repositories\Genealogy\GrupoRepository;
use App\Repositories\Genealogy\LugarRepository;
use App\Repositories\Genealogy\OrganizacionRepository;
use App\Support\Dominio\GedcomExporter;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;

/**
 * Privacy: organizations, places, surname pages, the tree and the GEDCOM leave out the living.
 */
class PrivacidadListadosTest extends PruebaDePrivacidad
{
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
        $this->assertStringContainsString("2 DATE 1898\r\n", $gedcom);
        $this->assertSame(0, preg_match('/DATE \d+ [A-Z]{3}/', $gedcom), 'only years leave the site');

        preg_match_all('/^\d (?:FAMS|FAMC|HUSB|WIFE|CHIL) (@\w+@)/m', $gedcom, $usados);
        preg_match_all('/^0 (@\w+@) /m', $gedcom, $definidos);
        $this->assertSame([], array_values(array_diff(array_unique($usados[1]), $definidos[1])), 'every pointer resolves');
    }
}
