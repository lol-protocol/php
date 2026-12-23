<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;
use Tests\Support\TestDatabases;

/**
 * Privacy: who is presumed alive by their dates and where the cut-off lies.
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
}
