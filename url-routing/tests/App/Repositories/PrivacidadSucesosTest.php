<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\RegistroRepository;
use App\Repositories\Genealogy\SucesoRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;
use Tests\Support\TestDatabases;

/**
 * Privacy: events, chronology and records that involve a living persona.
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
}
