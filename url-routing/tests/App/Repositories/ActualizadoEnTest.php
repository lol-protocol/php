<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\SitemapRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeActualizadoEn;
use Tests\Support\TestDatabases;

/**
 * The date of each page: nothing has one until someone writes it, and what moves it.
 */
class ActualizadoEnTest extends PruebaDeActualizadoEn
{
    #[DataProvider('drivers')]
    public function testNothingHasADateUntilSomeoneWritesIt(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);

        foreach (['personas', 'sucesos', 'registros', 'colecciones', 'grupos', 'organizaciones'] as $tabla) {
            $this->assertSame(0, (int)$db->fetchValue("SELECT COUNT(*) FROM {$tabla} WHERE actualizado_en IS NOT NULL"), $tabla);
        }
    }

    #[DataProvider('drivers')]
    public function testSitemapGivesTheDayOfEachPageAndNothingForARowWithoutOne(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->execute("UPDATE personas SET actualizado_en = '2026-03-04 10:11:12' WHERE id = ?", [self::JOSE]);
        $db->execute("UPDATE colecciones SET actualizado_en = '2026-05-06 23:59:59' WHERE id = 1048293");
        $repo = new SitemapRepository($db, Privacidad::publica());

        $personas = array_column($repo->entradas('10', 1), 'fecha', 'clave');
        $this->assertSame('2026-03-04', $personas[(string)self::JOSE], 'the day, not the time');
        $this->assertNull($personas['6128473104'], 'a row nobody wrote has no date');
        $this->assertSame(['1048293' => '2026-05-06'], array_column($repo->entradas('7', 1), 'fecha', 'clave'));
        $this->assertSame([null], array_unique(array_column($repo->entradas('l', 1), 'fecha')), 'places keep no dates');
    }

    /** A date never brings a hidden page back into the sitemap, nor hides a visible one. */
    #[DataProvider('drivers')]
    public function testTheDateDoesNotChangeWhoIsListed(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $antes = (new SitemapRepository($db, Privacidad::publica()))->claves('10', 1);
        $db->execute("UPDATE personas SET actualizado_en = '2026-01-01 00:00:00'");

        $this->assertSame($antes, (new SitemapRepository($db, Privacidad::publica()))->claves('10', 1));
    }

    /** A persona page lists her events: an event that changed after her own row did moves the page's day. */
    #[DataProvider('drivers')]
    public function testThePersonaPageTakesTheDayOfTheLatestOfItsVisibleEvents(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $suceso = (int)$db->fetchValue('SELECT suceso_id FROM suceso_participantes WHERE persona_id = ? ORDER BY suceso_id LIMIT 1', [self::JOSE]);
        $this->assertGreaterThan(0, $suceso, 'the seed gives José an event');
        $db->execute("UPDATE personas SET actualizado_en = '2026-03-04 10:00:00' WHERE id = ?", [self::JOSE]);
        $db->execute("UPDATE sucesos SET actualizado_en = '2026-06-07 10:00:00' WHERE id = ?", [$suceso]);
        $repo = new SitemapRepository($db, Privacidad::publica());

        $this->assertSame('2026-06-07', array_column($repo->entradas('10', 1), 'fecha', 'clave')[(string)self::JOSE]);

        $db->execute("UPDATE personas SET actualizado_en = '2026-08-09 10:00:00' WHERE id = ?", [self::JOSE]);
        $this->assertSame('2026-08-09', array_column($repo->entradas('10', 1), 'fecha', 'clave')[(string)self::JOSE], 'her own row, when later');
    }

    #[DataProvider('drivers')]
    public function testMarkingAPersonaAliveDoesNotMoveTheDate(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);

        (new PersonaRepository($db, Privacidad::propietario()))->fijarViva(self::JOSE, true);

        $this->assertNull(self::fecha($db, 'personas', self::JOSE), 'who may see the page is not what the page says');
    }
}
