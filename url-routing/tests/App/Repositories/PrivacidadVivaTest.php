<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;
use Tests\Support\TestDatabases;

/**
 * Privacy: a death record, a persona with no dates and the viva flag.
 */
class PrivacidadVivaTest extends PruebaDePrivacidad
{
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
