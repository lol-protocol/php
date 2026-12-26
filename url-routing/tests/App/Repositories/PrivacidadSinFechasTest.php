<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\LugarRepository;
use App\Repositories\Genealogy\OrganizacionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\RegistroRepository;
use App\Repositories\Genealogy\SitemapRepository;
use App\Repositories\Genealogy\SucesoRepository;
use App\Support\Datos\Database;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;
use Tests\Support\Siembra;
use Tests\Support\TestDatabases;

/** Quien no tiene fechas se oculta salvo que algo pruebe que es antigua, y un visitante solo lee el año de una fecha. */
final class PrivacidadSinFechasTest extends PruebaDePrivacidad
{
    /** @return list<int> a line of women with no dates: great-grandmother, grandmother and mother */
    private function linaje(Database $db): array
    {
        foreach ([6128479401 => null, 6128479402 => 6128479401, 6128479403 => 6128479402] as $id => $madre) {
            $db->ejecutar('INSERT INTO personas (id, nombres, apellidos, madre_id) VALUES (?, ?, ?, ?)', [$id, 'Prueba', 'Sinfecha', $madre]);
        }
        Siembra::enArbolPublico($db);

        return [6128479401, 6128479402, 6128479403];
    }

    /** @return list<int> */
    private function visibles(Database $db): array
    {
        return self::ids((new PersonaRepository($db, self::publica()))->buscar('Sinfecha'));
    }

    #[DataProvider('drivers')]
    public function testADescendantOfMoreThan110YearsAgoShowsAllHerAncestors(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $linaje = $this->linaje($db);
        $this->assertSame([], $this->visibles($db));
        $this->assertCount(3, (new PersonaRepository($db, Privacidad::propietario()))->buscar('Sinfecha'), 'the owner sees them');

        // Today is 2026-10-09: 110 years to the day is old enough, a day less is not.
        $this->nacida($db, 6128479404, '1916-10-10');
        $db->ejecutar('UPDATE personas SET padre_id = NULL, madre_id = ? WHERE id = ?', [$linaje[2], 6128479404]);
        $this->assertSame([], $this->visibles($db));

        $db->ejecutar("UPDATE sucesos SET fecha = '1916-10-09' WHERE id IN (SELECT suceso_id FROM suceso_participantes WHERE persona_id = 6128479404)");
        $this->assertSame($linaje, $this->visibles($db), 'however many undated generations are in between');
        $this->assertStringContainsString((string)$linaje[0], serialize((new SitemapRepository($db, self::publica()))->claves('10', 1)));
    }

    #[DataProvider('drivers')]
    public function testAnOldEventShowsHerAndHerAncestorsButNotHerDescendants(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        [$bisabuela, $abuela, $madre] = $this->linaje($db);
        $this->suceso($db, 412999400, 'matrimonio', '1950-01-01', [$madre]);
        $this->assertSame([], $this->visibles($db), 'who married in 1950 may be alive');

        $this->suceso($db, 412999401, 'matrimonio', '1890-01-01', []);
        $this->participa($db, 412999401, $abuela, 'testigo');
        $this->assertSame([$bisabuela, $abuela], $this->visibles($db), 'whoever was there in 1890 was born by then; her daughter, who knows');
    }

    /** The mark says that she died, not when; an undated death says no more. */
    #[DataProvider('drivers')]
    public function testBeingMarkedAsDeadIsNotADate(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        [$bisabuela, $abuela] = $this->linaje($db);
        $db->ejecutar('UPDATE personas SET viva = FALSE WHERE id = ?', [$bisabuela]);
        $db->ejecutar("INSERT INTO sucesos (id, tipo) VALUES (412999402, 'defuncion')");
        $this->participa($db, 412999402, $abuela, 'principal');
        $this->assertSame([], $this->visibles($db));

        $db->ejecutar("UPDATE sucesos SET fecha = '1970-01-01' WHERE id = 412999402");
        $this->assertSame([$abuela], $this->visibles($db), 'her own death, 56 years ago, dates her; it says little of her mother');
    }

    /** Someone recorded as her own ancestor must not hang the site. */
    #[DataProvider('drivers')]
    public function testALoopInTheDataEnds(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        [$bisabuela, , $madre] = $this->linaje($db);
        $db->ejecutar('UPDATE personas SET madre_id = ? WHERE id = ?', [$madre, $bisabuela]);

        $this->assertSame([], $this->visibles($db));
    }

    #[DataProvider('drivers')]
    public function testAVisitorReadsOnlyTheYearOfEveryDate(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        // No parishioner of the seed is shown to a visitor: José joins, with whole dates.
        $db->ejecutar("INSERT INTO organizacion_miembros (organizacion_id, persona_id, rol, desde, hasta) VALUES (10232, ?, 'feligrés', '1890-02-03', '1900-04-05')", [self::JOSE]);
        $leer = static fn(Privacidad $p): string => json_encode([
            (new PersonaRepository($db, $p))->find(self::ANTONIO), (new PersonaRepository($db, $p))->cronologia(self::ANTONIO),
            (new PersonaRepository($db, $p))->buscar('García'), (new SucesoRepository($db, $p))->find(412000003),
            (new SucesoRepository($db, $p))->registros(412000003), (new SucesoRepository($db, $p))->buscar(''),
            (new RegistroRepository($db, $p))->find(81372003), (new RegistroRepository($db, $p))->sucesos(81372003),
            (new RegistroRepository($db, $p))->buscar(''), (new RegistroRepository($db, $p))->aportadosPor(1),
            (new LugarRepository($db, $p))->personas('es'), (new LugarRepository($db, $p))->sucesos('es'),
            (new OrganizacionRepository($db, $p))->miembros(10232), (new OrganizacionRepository($db, $p))->registros(10233),
        ], JSON_THROW_ON_ERROR);

        $visto = $leer(self::publica());
        $this->assertSame(0, preg_match('/"\d{4}-\d{2}-\d{2}/', $visto), $visto);
        foreach (['"nacimiento":"1898"', '"fecha":"1898"', '"desde":"1890"', '"hasta":"1900"'] as $anio) {
            $this->assertStringContainsString($anio, $visto);
        }
        $this->assertStringContainsString('"1898-01-20"', $leer(Privacidad::propietario()), 'the owner reads them whole');
    }
}
