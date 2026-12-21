<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;
use Tests\Support\TestDatabases;

/**
 * What a visitor may see about living people, on every available engine.
 *
 * "Today" is fixed at 2026-10-09, so the cut-off is 1916-10-09 and, in the demo
 * seed, these are presumed alive: Juan (1925), Rosa (1928), Elena (1929),
 * Carlos (1952) and Lucía (1955). José, María, Antonio and Carmen were born
 * earlier. The owner's view is covered by GenealogyRepositoriesTest.
 */
class PrivacidadRepositoriesTest extends PruebaDePrivacidad
{
    // --- who is presumed alive -------------------------------------------------

    #[DataProvider('drivers')]
    public function testOnlyPeopleBornRecentlyWithNoDeathAreHidden(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), self::publica());

        foreach (self::VIVAS as $id) {
            $this->assertTrue($repo->find($id)['oculta'], "{$id} should be hidden");
        }
        foreach (self::FALLECIDAS as $id) {
            $this->assertFalse($repo->find($id)['oculta'], "{$id} should be visible");
        }
    }

    /** María and Carmen have no death recorded, but were born over a century ago: nothing says they live. */
    #[DataProvider('drivers')]
    public function testOldPeopleWithoutADeathRecordAreNotPresumedAlive(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), self::publica());

        $this->assertNull($repo->find(self::MARIA)['defuncion']);
        $this->assertFalse($repo->find(self::MARIA)['oculta']);
        $this->assertFalse($repo->find(self::CARMEN)['oculta']);
    }

    #[DataProvider('drivers')]
    public function testTheCutOffMovesWithTheDate(string $driver): void
    {
        // In 2040 the cut-off is 1930-01-01: Juan, Rosa and Elena are old enough, Carlos and Lucía are not.
        $repo = new PersonaRepository($this->db($driver), self::publica(new \DateTimeImmutable('2040-01-01')));

        foreach ([self::JUAN, self::ROSA, self::ELENA] as $id) {
            $this->assertFalse($repo->find($id)['oculta'], (string)$id);
        }
        foreach ([self::CARLOS, self::LUCIA] as $id) {
            $this->assertTrue($repo->find($id)['oculta'], (string)$id);
        }
    }

    #[DataProvider('drivers')]
    public function testTheBoundaryIsExactlyOneHundredAndTenYearsOfBirthdays(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $limite = self::publica()->umbral();
        $dia = (new \DateTimeImmutable($limite))->modify('+1 day')->format('Y-m-d');

        $this->nacida($db, 6128479001, $limite);
        $this->nacida($db, 6128479002, $dia);
        $repo = new PersonaRepository($db, self::publica());

        $this->assertFalse($repo->find(6128479001)['oculta'], 'born exactly on the cut-off: old enough');
        $this->assertTrue($repo->find(6128479002)['oculta'], 'born one day later: still presumed alive');
    }

    #[DataProvider('drivers')]
    public function testADeathRecordMakesAnyoneVisible(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $this->nacida($db, 6128479003, '2000-01-01');
        $this->suceso($db, 412999003, 'defuncion', '2020-05-05', [6128479003]);

        $this->assertFalse((new PersonaRepository($db, self::publica()))->find(6128479003)['oculta']);
    }

    /** Nothing says an undated persona lives, and hiding every undated ancestor would hollow out the catalog. */
    #[DataProvider('drivers')]
    public function testAPersonaWithNoDatesIsNotPresumedAlive(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->execute("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479004, 'Sin', 'Fechas')");

        $this->assertFalse((new PersonaRepository($db, self::publica()))->find(6128479004)['oculta']);
    }

    // --- the explicit flag ------------------------------------------------------

    #[DataProvider('drivers')]
    public function testTheVivaFlagOverridesWhatDatesSay(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->execute('UPDATE personas SET viva = TRUE WHERE id = ?', [self::JOSE]);
        $db->execute('UPDATE personas SET viva = FALSE WHERE id = ?', [self::JUAN]);
        $db->execute("INSERT INTO personas (id, nombres, apellidos, viva) VALUES (6128479005, 'Sin', 'Fechas pero viva', TRUE)");
        $repo = new PersonaRepository($db, self::publica());

        $this->assertTrue($repo->find(self::JOSE)['oculta'], 'viva = TRUE hides someone the dates say died in 1941');
        $this->assertFalse($repo->find(self::JUAN)['oculta'], 'viva = FALSE shows someone the dates would hide');
        $this->assertTrue($repo->find(6128479005)['oculta'], 'viva = TRUE hides an undated persona');
        $this->assertTrue($repo->find(self::CARLOS)['oculta'], 'NULL still deduces');
        $this->assertSame('Juan', $repo->find(self::JUAN)['nombres']);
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
        $this->assertFalse($visita->find(self::JUAN)['oculta']);

        $this->assertTrue($dueno->fijarViva(self::JUAN, null));
        $this->assertNull($dueno->marcaViva(self::JUAN));
        $this->assertTrue($visita->find(self::JUAN)['oculta'], 'back to deducing it from the dates');
    }

    #[DataProvider('drivers')]
    public function testSettingTheFlagOfAPersonaThatDoesNotExistChangesNothing(string $driver): void
    {
        $dueno = new PersonaRepository(TestDatabases::fresh($driver, 'genealogy', seed: true), Privacidad::propietario());

        $this->assertFalse($dueno->fijarViva(6128470000, true));
        $this->assertNull($dueno->marcaViva(6128470000));
    }
}
