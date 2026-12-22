<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\SolicitudRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabases;

/** Solicitudes de datos: la depuración de las viejas cerradas y el aviso de cada nueva una sola vez y sin datos personales. */
final class SolicitudDepuracionRepositoryTest extends PruebaDeSolicitudRepository
{

    #[DataProvider('drivers')]
    public function testErasingTheDataOfOldClosedOnesKeepsTheRestAndHappensOnce(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $repo = new SolicitudRepository($db);
        $ahora = 1_700_000_000;
        $vieja = $repo->crear(self::ELLA, 'acceso', 'Texto viejo', 'vieja@example.com', $ahora - 800 * 86400);
        $repo->cerrar($vieja, 'atender', 'Respondida', $ahora - 400 * 86400);
        $reciente = $repo->crear(self::ELLA, 'acceso', 'Texto reciente', 'reciente@example.com', $ahora - 100 * 86400);
        $repo->cerrar($reciente, 'atender', 'Respondida', $ahora - 40 * 86400);
        $pendiente = $repo->crear(self::OTRA, 'supresion', 'Sigue esperando', 'espera@example.com', $ahora - 900 * 86400);

        $this->assertSame([$vieja], $repo->depurar(12, $ahora));
        $this->assertSame([], $repo->depurar(12, $ahora), 'once');

        $v = $repo->ver($vieja);
        $this->assertSame(['', '', null], [$v['contacto'], $v['detalle'], $v['nota']]);
        $this->assertNotNull($v['depurado_en']);
        $this->assertSame(['atendida', 'acceso', self::ELLA], [$v['estado'], $v['derecho'], (int)$v['persona_id']], 'what is not personal stays');
        $this->assertSame('reciente@example.com', $repo->ver($reciente)['contacto'], 'not old enough');
        $this->assertSame('espera@example.com', $repo->ver($pendiente)['contacto'], 'one still waiting is never erased, however old');
        $this->assertSame([$reciente], $repo->depurar(1, $ahora), 'a shorter retention reaches the recent one');
    }

    #[DataProvider('drivers')]
    public function testTheSolicitudsOfASuppressedPersonaStayUntilTheirDataIsErased(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $repo = new SolicitudRepository($db);
        $n = $repo->crear(self::ELLA, 'supresion', 'x', 'a@example.com');

        // there is no persona with that id at all: persona_id is not a foreign key, so a suppression never finds it in the way
        $this->assertSame(self::ELLA, (int)$repo->ver($n)['persona_id']);
        $this->assertSame(0, (int)$db->fetchValue('SELECT COUNT(*) FROM personas WHERE id = ?', [self::ELLA]));
    }

    #[DataProvider('drivers')]
    public function testEachNewSolicitudIsAnnouncedOnceInOrderAndWithoutPersonalData(string $driver): void
    {
        $repo = new SolicitudRepository(TestDatabases::fresh($driver, 'genealogy'));
        $segunda = $repo->crear(self::OTRA, 'supresion', 'Texto privado', 'otra@example.com', 1_700_000_100);
        $primera = $repo->crear(self::ELLA, 'acceso', 'Mi dirección es Calle Falsa 123', 'ella@example.com', 1_700_000_000);

        $nuevas = $repo->avisarNuevas();

        $this->assertSame([$primera, $segunda], array_column($nuevas, 'id'), 'oldest first, by arrival');
        $this->assertSame(['id' => $primera, 'persona_id' => self::ELLA, 'derecho' => 'acceso', 'creado_en' => date('Y-m-d H:i:s', 1_700_000_000)], $nuevas[0]);
        $json = json_encode($nuevas, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('ella@example.com', $json);
        $this->assertStringNotContainsString('Calle Falsa', $json);
        $this->assertSame([], $repo->avisarNuevas(), 'once: the second run has nothing to say');

        $tercera = $repo->crear(self::ELLA, 'rectificacion', 'x', 'a@example.com');
        $this->assertSame([$tercera], array_column($repo->avisarNuevas(), 'id'), 'only what arrived since');
    }

    #[DataProvider('drivers')]
    public function testASolicitudAlreadyClosedNeedsNoAnnouncement(string $driver): void
    {
        $repo = new SolicitudRepository(TestDatabases::fresh($driver, 'genealogy'));
        $cerrada = $repo->crear(self::ELLA, 'acceso', 'x', 'a@example.com');
        $repo->cerrar($cerrada, 'atender', null);
        $abierta = $repo->crear(self::OTRA, 'acceso', 'x', 'b@example.com');

        $this->assertSame([$abierta], array_column($repo->avisarNuevas(), 'id'));
    }
}
