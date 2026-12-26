<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;
use Tests\Support\Siembra;
use Tests\Support\TestDatabases;

/**
 * Privacy: a death record and how long ago it was, a persona with no dates (more in PrivacidadSinFechasTest) and the viva flag.
 */
class PrivacidadVivaTest extends PruebaDePrivacidad
{
    #[DataProvider('drivers')]
    public function testADeathShowsHerOnlyWhenItIsFiftyYearsOld(string $driver): void
    {
        $this->assertSame(50, Privacidad::ANIOS_DEFUNCION);
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $visita = new PersonaRepository($db, self::publica());
        // Today is 2026-10-09. Fifty years to the day is old enough, as with ANIOS_VIVA; her birth does not matter.
        $casos = [['1950-01-01', '1976-10-09', false], ['1950-01-01', '1976-10-10', true], ['1850-01-01', '2026-10-08', true], ['1970-01-01', '1971-01-01', false]];
        foreach ($casos as $i => [$nace, $muere, $oculta]) {
            $id = 6128479010 + $i;
            $this->nacida($db, $id, $nace);
            $this->suceso($db, 412999010 + $i, 'defuncion', $muere, [$id]);

            $persona = $visita->find($id);
            $this->assertSame($oculta, (bool)$persona['oculta'], "murió el {$muere}");
            $this->assertSame($oculta ? Privacidad::NOMBRE_PRIVADO : 'Prueba', $persona['nombres'], 'she is not said to be alive');
            $this->assertSame($oculta ? null : substr($muere, 0, 4), $persona['defuncion']);
        }
        $this->assertSame([6128479010, 6128479013], self::ids($visita->buscar('Límite')), 'nor can the others be found');
        $this->assertCount(4, (new PersonaRepository($db, Privacidad::propietario()))->buscar('Límite'), 'the owner sees them all');
    }

    #[DataProvider('drivers')]
    public function testADeathWithNoDateOrWithTwoCountsAsTheLatestItCouldBe(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        foreach ([6128479020 => '1950-01-01', 6128479021 => '1900-01-01', 6128479022 => '1900-01-01'] as $id => $nace) {
            $this->nacida($db, $id, $nace);
        }
        $db->ejecutar("INSERT INTO sucesos (id, tipo, fecha) VALUES (412999020, 'defuncion', NULL), (412999021, 'defuncion', NULL)");
        $this->participa($db, 412999020, 6128479020, 'principal');
        $this->participa($db, 412999021, 6128479021, 'principal');
        $this->suceso($db, 412999022, 'defuncion', '1960-01-01', [6128479022]);
        $this->suceso($db, 412999023, 'defuncion', '1990-01-01', [6128479022]);
        $visita = new PersonaRepository($db, self::publica());

        $this->assertTrue($visita->find(6128479020)['oculta'], 'she may have died yesterday');
        $this->assertFalse($visita->find(6128479021)['oculta'], 'born over 110 years ago: as with no death at all');
        $this->assertTrue($visita->find(6128479022)['oculta'], 'two dates that disagree: the later one');
    }

    /** Nothing says an undated persona lives, nor that she does not: she is not shown, and not said to be alive. */
    #[DataProvider('drivers')]
    public function testAPersonaWithNoDatesIsHiddenButNotSaidToBeAlive(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479004, 'Sin', 'Fechas')");
        Siembra::enArbolPublico($db);

        $this->assertSame(Privacidad::NOMBRE_PRIVADO, (new PersonaRepository($db, self::publica()))->find(6128479004)['nombres']);
    }

    // --- the explicit flag ------------------------------------------------------

    #[DataProvider('drivers')]
    public function testTheVivaFlagOverridesWhatDatesSay(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar('UPDATE personas SET viva = TRUE WHERE id = ?', [self::JOSE]);
        $db->ejecutar('UPDATE personas SET viva = FALSE WHERE id = ?', [self::JUAN]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, viva) VALUES (6128479005, 'Sin', 'Fechas pero viva', TRUE)");
        Siembra::enArbolPublico($db);
        $repo = new PersonaRepository($db, self::publica());

        $this->assertTrue($repo->find(self::JOSE)['oculta'], 'viva = TRUE hides someone the dates say died in 1941');
        $this->assertTrue($repo->find(self::JUAN)['oculta'], 'viva = FALSE says that he died, not when: born in 1925, it may be recent');
        $this->assertTrue($repo->find(6128479005)['oculta'], 'viva = TRUE hides an undated persona');
        $this->assertTrue($repo->find(self::CARLOS)['oculta'], 'NULL still deduces');
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $repo->find(self::JUAN)['nombres'], 'but he is no longer said to be alive');
        $this->suceso($db, 412999030, 'defuncion', '1970-01-01', [self::JUAN]);
        $this->assertSame('Juan', $repo->find(self::JUAN)['nombres'], 'with the date, he is shown');
    }

    /** What the owner's form does: set the flag, read it back, and let a visitor's view follow it. */
    #[DataProvider('drivers')]
    public function testTheFlagCanBeSetAndReadBack(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $dueno = new PersonaRepository($db, Privacidad::propietario());
        $visita = new PersonaRepository($db, self::publica());

        $this->assertNull($dueno->marcaViva(self::CARLOS), 'unset reads as null');

        $this->assertTrue($dueno->fijarViva(self::JOSE, true));
        $this->assertTrue($dueno->marcaViva(self::JOSE));
        $this->assertTrue($visita->find(self::JOSE)['oculta']);

        $this->assertTrue($dueno->fijarViva(self::JUAN, false));
        $this->assertFalse($dueno->marcaViva(self::JUAN), 'false is not "no value"');
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $visita->find(self::JUAN)['nombres']);

        $this->assertTrue($dueno->fijarViva(self::JUAN, null));
        $this->assertNull($dueno->marcaViva(self::JUAN));
        $this->assertSame(Privacidad::NOMBRE_OCULTO, $visita->find(self::JUAN)['nombres'], 'back to deducing it from the dates');
    }

    #[DataProvider('drivers')]
    public function testSettingTheFlagOfAPersonaThatDoesNotExistChangesNothing(string $driver): void
    {
        $dueno = new PersonaRepository(TestDatabases::fresh($driver, 'genealogy', seed: true), Privacidad::propietario());

        $this->assertFalse($dueno->fijarViva(6128470000, true));
        $this->assertNull($dueno->marcaViva(6128470000));
    }
}
