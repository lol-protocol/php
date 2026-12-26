<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Repositories\Genealogy\GrupoRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\RectificacionRepository;
use App\Repositories\Genealogy\RegistroRepository;
use App\Repositories\Genealogy\RevisionRepository;
use App\Repositories\Genealogy\SitemapRepository;
use App\Repositories\Genealogy\SucesoRepository;
use App\Support\Datos\Database;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;
use Tests\Support\TestDatabases;

/** Los textos libres se ocultan a un visitante hasta que el propietario los lee y los publica (migración 022). */
final class RevisionRepositoryTest extends PruebaDePrivacidad
{
    private const LLEGADA = 412000005;
    private const PARTIDA = 81372003;

    /** The seed with every text waiting to be read, as a real database is right after the migration. */
    private function sinRevisar(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        foreach (['registros', 'sucesos', 'colecciones', 'grupos'] as $tabla) {
            $db->ejecutar("UPDATE {$tabla} SET revisado_en = NULL, revisado_publico = FALSE");
        }
        $db->ejecutar("UPDATE grupos SET origen = 'Oviedo', descripcion = 'Un apellido frecuente.' WHERE id = 582317");

        return $db;
    }

    private static function huella(RevisionRepository $repo, string $tipo, int $id): string
    {
        foreach ($repo->pendientes() as $t) {
            if ([$t['tipo'], $t['id']] === [$tipo, $id]) {
                return $t['huella'];
            }
        }

        return '';
    }

    #[DataProvider('drivers')]
    public function testAVisitorReadsNoTextNobodyHasRead(string $driver): void
    {
        $db = $this->sinRevisar($driver);
        $p = self::publica();
        $registros = new RegistroRepository($db, $p);
        $sucesos = new SucesoRepository($db, $p);

        $this->assertNull($registros->find(self::PARTIDA), 'a record is its texts: all of it is hidden');
        $this->assertSame([], $registros->buscar(''));
        $this->assertSame([], $sucesos->registros(412000003));
        $this->assertSame([], (new SitemapRepository($db, $p))->claves('8', 1));
        $this->assertNull($sucesos->find(self::LLEGADA)['descripcion'], 'the event stays, without its description');
        $this->assertSame([], $sucesos->buscar('Llega a'), 'nor can the text be guessed by searching');
        $this->assertSame([null], array_values(array_unique(array_column((new PersonaRepository($db, $p))->cronologia(self::ANTONIO), 'descripcion'))));
        $this->assertNull((new ColeccionRepository($db, $p))->find(1048293)['descripcion']);
        $grupo = (new GrupoRepository($db, $p))->find(582317);
        $this->assertSame([null, null, 'García'], [$grupo['origen'], $grupo['descripcion'], $grupo['apellido']]);

        $dueno = Privacidad::propietario();
        $this->assertNotNull((new RegistroRepository($db, $dueno))->find(self::PARTIDA), 'the owner reads everything');
        $this->assertSame('Oviedo', (new GrupoRepository($db, $dueno))->find(582317)['origen']);
        $this->assertStringContainsString('Oviedo', (new SucesoRepository($db, $dueno))->find(self::LLEGADA)['descripcion']);
    }

    #[DataProvider('drivers')]
    public function testPublishingShowsItAndReservingOnlyTakesItOffTheQueue(string $driver): void
    {
        $db = $this->sinRevisar($driver);
        $repo = new RevisionRepository($db);
        $esperan = $repo->cuantasEsperan();
        $this->assertCount($esperan, $repo->pendientes());
        $this->assertSame([], $repo->decididas());

        $this->assertTrue($repo->decidir('registro', self::PARTIDA, self::huella($repo, 'registro', self::PARTIDA), 'publicar'));
        $this->assertTrue($repo->decidir('suceso', self::LLEGADA, self::huella($repo, 'suceso', self::LLEGADA), 'reservar'));

        $this->assertSame('1898', (new RegistroRepository($db, self::publica()))->find(self::PARTIDA)['fecha']);
        $this->assertNull((new SucesoRepository($db, self::publica()))->find(self::LLEGADA)['descripcion']);
        $this->assertSame($esperan - 2, $repo->cuantasEsperan());
        $decididas = array_column($repo->decididas(), 'publico', 'id');
        ksort($decididas);
        $this->assertSame([self::PARTIDA => true, self::LLEGADA => false], $decididas);

        $this->assertTrue($repo->reabrir('registro', self::PARTIDA));
        $this->assertNull((new RegistroRepository($db, self::publica()))->find(self::PARTIDA));
        $this->assertSame($esperan - 1, $repo->cuantasEsperan());
        $this->assertFalse($repo->reabrir('registro', 1));
    }

    #[DataProvider('drivers')]
    public function testATextThatChangesIsReadAgain(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("UPDATE sucesos SET revisado_en = '2026-01-01 00:00:00' WHERE id = ?", [self::LLEGADA]);
        $visita = new SucesoRepository($db, self::publica());
        $this->assertNotNull($visita->find(self::LLEGADA)['descripcion']);
        $repo = new RevisionRepository($db);
        $this->assertSame(0, $repo->cuantasEsperan());

        (new RectificacionRepository($db))->rectificar(self::ANTONIO, 'sucesos.descripcion', 'Llega con su hermana Pilar.', self::LLEGADA, null, true);

        $this->assertNull($visita->find(self::LLEGADA)['descripcion'], 'nobody has read the new one');
        $this->assertSame(1, $repo->cuantasEsperan());

        $huella = self::huella($repo, 'suceso', self::LLEGADA);
        $db->ejecutar("UPDATE sucesos SET descripcion = 'Otra cosa' WHERE id = ?", [self::LLEGADA]);
        $this->assertFalse($repo->decidir('suceso', self::LLEGADA, $huella, 'publicar'), 'it changed while the owner was reading');
        $this->assertNull($visita->find(self::LLEGADA)['descripcion']);
    }

    /** A record with an empty title is hidden like the rest, so it has to be on the queue to be published. */
    #[DataProvider('drivers')]
    public function testARecordWithNothingWrittenStillWaits(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO registros (id, titulo, tipo) VALUES (81372099, '', 'acta')");
        $repo = new RevisionRepository($db);

        $this->assertSame([['registro', 81372099, []]], array_map(static fn(array $t): array => [$t['tipo'], $t['id'], $t['textos']], $repo->pendientes()));
        $this->assertTrue($repo->decidir('registro', 81372099, self::huella($repo, 'registro', 81372099), 'publicar'));
        $this->assertNotNull((new RegistroRepository($db, self::publica()))->find(81372099));
    }

    #[DataProvider('drivers')]
    public function testAPageOfTheQueueIsCut(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        for ($i = 1; $i <= RevisionRepository::POR_PAGINA + 5; $i++) {
            $db->ejecutar("INSERT INTO sucesos (id, tipo, descripcion) VALUES (?, 'otro', 'x')", [412990000 + $i]);
        }
        $repo = new RevisionRepository($db);

        $this->assertCount(RevisionRepository::POR_PAGINA, $repo->pendientes());
        $this->assertSame(RevisionRepository::POR_PAGINA + 5, $repo->cuantasEsperan());
    }
}
