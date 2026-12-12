<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\RetiroRepository;
use App\Repositories\Genealogy\SitemapRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** Pedidos de retiro write, so each test gets its own seeded database, on SQLite and PostgreSQL. */
class RetiroRepositoryTest extends TestCase
{
    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    #[DataProvider('drivers')]
    public function testAPedidoIsNumberedAndEveryDecisionIsAppended(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);

        $primero = $repo->crear('persona', 6128473105, 'me_nombra', 'Es falso.', 'a@example.com');
        $segundo = $repo->crear('grupo', 582317, 'otro', 'Otro.', 'b@example.com');
        $this->assertSame([1, 2], [$primero, $segundo]);
        $this->assertFalse($repo->retirado('persona', 6128473105), 'a new pedido hides nothing');

        $this->assertTrue($repo->decidir($primero, 'ocultar', 'Lo reviso.'));
        $this->assertTrue($repo->retirado('persona', 6128473105));
        $this->assertFalse($repo->retirado('persona', 6128473106), 'only that page');
        $this->assertFalse($repo->decidir(99, 'retirar', null), 'no such pedido');

        $todos = $repo->todos();
        $this->assertSame([$segundo, $primero], array_map('intval', array_column($todos, 'id')), 'pending ones first');
        $this->assertSame(['recibido', 'oculto'], array_column($todos[1]['eventos'], 'estado'));
        $this->assertSame([null, 'Lo reviso.'], array_column($todos[1]['eventos'], 'nota'));

        $this->assertTrue($repo->decidir($primero, 'rechazar', null));
        $this->assertFalse($repo->retirado('persona', 6128473105), 'rejected: shown again');
    }

    #[DataProvider('drivers')]
    public function testOnlyWhatAVisitorSeesCanBeReported(string $driver): void
    {
        $repo = new RetiroRepository(TestDatabases::seeded($driver, 'genealogy'));

        $this->assertTrue($repo->existe('persona', 6128473105));
        $this->assertTrue($repo->existe('registro', 81372002));
        $this->assertFalse($repo->existe('registro', 81372001), 'it would give a living person away');
        $this->assertFalse($repo->existe('persona', 6128473199), 'no such persona');
        $this->assertFalse($repo->existe('lugar', 1), 'not a type that can be reported');
    }

    #[DataProvider('drivers')]
    public function testAWithdrawnPageLeavesAVisitorsSearchButNotTheOwners(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $ids = static fn(array $filas): array => array_map('intval', array_column($filas, 'id'));
        $visitante = static fn(string $clase) => new $clase($db, Privacidad::publica());
        $propietario = static fn(string $clase) => new $clase($db, Privacidad::propietario());

        $casos = [
            ['persona', 6128473101, \App\Repositories\Genealogy\PersonaRepository::class, 'josé'],
            ['grupo', 582317, \App\Repositories\Genealogy\GrupoRepository::class, 'garcía'],
            ['registro', 81372002, \App\Repositories\Genealogy\RegistroRepository::class, 'matrimonio'],
            ['organizacion', 10232, \App\Repositories\Genealogy\OrganizacionRepository::class, ''],
            ['coleccion', 1048293, \App\Repositories\Genealogy\ColeccionRepository::class, ''],
            ['suceso', 412000006, \App\Repositories\Genealogy\SucesoRepository::class, 'matrimonio'],
        ];
        foreach ($casos as [$tipo, $id, $clase, $texto]) {
            $this->assertContains($id, $ids($visitante($clase)->buscar($texto)), "{$tipo}: precondition");
            $repo->decidir($repo->crear($tipo, $id, 'otro', 'x', 'c@example.com'), 'ocultar', null);
            $this->assertNotContains($id, $ids($visitante($clase)->buscar($texto)), "{$tipo}: out of a visitor's search");
            $this->assertContains($id, $ids($propietario($clase)->buscar($texto)), "{$tipo}: the owner still finds it");
        }
    }

    #[DataProvider('drivers')]
    public function testAWithdrawnPersonaIsMaskedAndHerEventsAndRecordsLeaveTheVisitorsView(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $visitante = Privacidad::publica();
        $personas = static fn() => $db->fetchAll('SELECT id, nombres, oculta FROM ' . $visitante->personas() . ' p WHERE id = 6128473101');

        $this->assertSame('José', $personas()[0]['nombres'], 'precondition');
        $suceso = (int)$db->fetchValue('SELECT suceso_id FROM suceso_participantes WHERE persona_id = 6128473101 LIMIT 1');
        $this->assertNotNull($db->fetchValue('SELECT 1 FROM ' . $visitante->sucesos() . ' e WHERE e.id = ?', [$suceso]), 'precondition: the event is visible');

        $repo->decidir($repo->crear('persona', 6128473101, 'familiar', 'x', 'c@example.com'), 'retirar', null);
        $this->assertSame('Persona privada', $personas()[0]['nombres']);
        $this->assertNull($db->fetchValue('SELECT 1 FROM ' . $visitante->sucesos() . ' e WHERE e.id = ?', [$suceso]), 'her events go too');
        $this->assertNotNull($db->fetchValue('SELECT 1 FROM ' . Privacidad::propietario()->sucesos() . ' e WHERE e.id = ?', [$suceso]));
    }

    #[DataProvider('drivers')]
    public function testAWithdrawnPageLeavesTheSitemap(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $sitemap = new SitemapRepository($db, Privacidad::publica());
        $this->assertContains('81372002', $sitemap->claves('8', 1));

        $repo->decidir($repo->crear('registro', 81372002, 'terminos', 'x', 'c@example.com'), 'retirar', null);
        $this->assertNotContains('81372002', $sitemap->claves('8', 1));
        $this->assertContains('582317', $sitemap->claves('6', 1), 'the other types still list');
    }

    /** Moves a pedido's arrival back in time, so a test does not have to wait for a deadline. */
    private static function llegoHace(\App\Support\Datos\Database $db, int $numero, int $horas, int $ahora): void
    {
        $db->execute('UPDATE pedidos_retiro SET creado_en = ? WHERE id = ?', [date('Y-m-d H:i:s', $ahora - $horas * 3600), $numero]);
    }

    #[DataProvider('drivers')]
    public function testPendientesAreTheOnesWaitingOldestFirstWithoutPersonalData(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $ahora = 1_800_000_000;
        $reciente = $repo->crear('persona', 6128473105, 'me_nombra', 'Es falso: no vivo allí.', 'secreto@example.com');
        $viejo = $repo->crear('suceso', 412000001, 'terminos', 'Insulta a mi madre.', 'otro@example.com');
        $decidido = $repo->crear('grupo', 582317, 'otro', 'Otro.', 'c@example.com');
        self::llegoHace($db, $reciente, 2, $ahora);
        self::llegoHace($db, $viejo, 50, $ahora);
        self::llegoHace($db, $decidido, 100, $ahora);
        $repo->decidir($decidido, 'rechazar', null);

        $pendientes = $repo->pendientes($ahora);

        $this->assertSame([$viejo, $reciente], array_column($pendientes, 'id'), 'oldest first, and not the one already decided');
        $this->assertSame([50, 2], array_column($pendientes, 'horas'));
        $this->assertSame(['id', 'tipo', 'recurso_id', 'motivo', 'creado_en', 'horas'], array_keys($pendientes[0]));
        $this->assertStringNotContainsString('secreto@example.com', json_encode($pendientes));
        $this->assertStringNotContainsString('Insulta', json_encode($pendientes), 'a cron mail must not carry what they wrote');
    }

    #[DataProvider('drivers')]
    public function testOcultarVencidosHidesOnlyThosePastTheDeadlineAndSaysWhy(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $ahora = 1_800_000_000;
        $tarde = $repo->crear('persona', 6128473105, 'me_nombra', 'a', 'a@example.com');
        $justo = $repo->crear('persona', 6128473106, 'familiar', 'b', 'b@example.com');
        $a_tiempo = $repo->crear('persona', 6128473107, 'otro', 'c', 'c@example.com');
        $rechazado = $repo->crear('persona', 6128473108, 'otro', 'd', 'd@example.com');
        self::llegoHace($db, $tarde, 30, $ahora);
        self::llegoHace($db, $justo, 24, $ahora);
        self::llegoHace($db, $a_tiempo, 23, $ahora);
        self::llegoHace($db, $rechazado, 90, $ahora);
        $repo->decidir($rechazado, 'rechazar', 'No es cierto.');

        $ocultados = $repo->ocultarVencidos(24, $ahora);

        $this->assertSame([$tarde, $justo], $ocultados, 'the deadline itself counts as late; 23 hours does not');
        $this->assertTrue($repo->retirado('persona', 6128473105));
        $this->assertTrue($repo->retirado('persona', 6128473106));
        $this->assertFalse($repo->retirado('persona', 6128473107), 'still on time: shown');
        $this->assertFalse($repo->retirado('persona', 6128473108), 'the owner already rejected it: untouched');

        $eventos = array_column(array_filter($repo->todos(), static fn(array $p): bool => (int)$p['id'] === $tarde), 'eventos')[0];
        $this->assertSame(['recibido', 'oculto'], array_column($eventos, 'estado'));
        $this->assertStringContainsString('Oculto automáticamente', (string)$eventos[1]['nota']);
        $this->assertStringContainsString('30 horas', (string)$eventos[1]['nota']);
        $this->assertStringContainsString('plazo de 24 h', (string)$eventos[1]['nota']);
        $this->assertSame(date('Y-m-d H:i:s', $ahora), $eventos[1]['ocurrido_en'], 'the record says when');

        $this->assertSame([], $repo->ocultarVencidos(24, $ahora), 'a second run has nothing left to hide');
        $this->assertSame([$a_tiempo], array_column($repo->pendientes($ahora), 'id'));
    }

    #[DataProvider('drivers')]
    public function testTheOwnerCanStillRejectWhatWasHiddenAutomatically(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $ahora = 1_800_000_000;
        $numero = $repo->crear('persona', 6128473105, 'me_nombra', 'a', 'a@example.com');
        self::llegoHace($db, $numero, 40, $ahora);
        $repo->ocultarVencidos(24, $ahora);
        $this->assertTrue($repo->retirado('persona', 6128473105));

        $this->assertTrue($repo->decidir($numero, 'rechazar', 'Revisado: no hay nada que retirar.'));

        $this->assertFalse($repo->retirado('persona', 6128473105), 'rejecting brings the page back, as ever');
        $eventos = $repo->todos()[0]['eventos'];
        $this->assertSame(['recibido', 'oculto', 'rechazado'], array_column($eventos, 'estado'));
    }

    #[DataProvider('drivers')]
    public function testDepurarErasesPersonalDataOfOldResolvedPedidosOnly(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $resuelto = $repo->crear('persona', 6128473105, 'me_nombra', 'Es falso.', 'a@example.com', 'acusación');
        $pendiente = $repo->crear('grupo', 582317, 'otro', 'Otro.', 'b@example.com');
        $repo->decidir($resuelto, 'retirar', 'Hecho.');

        $this->assertSame([], $repo->depurar(12), 'resolved today: kept');
        $ahora = strtotime('+13 months');

        $this->assertSame([$resuelto], $repo->depurar(12, $ahora), 'the pending one is never touched');
        $this->assertSame([], $repo->depurar(12, $ahora), 'and not twice');

        $porId = array_column($repo->todos(), null, 'id');
        $this->assertSame(['', ''], [$porId[$resuelto]['detalle'], $porId[$resuelto]['contacto']]);
        $this->assertNull($porId[$resuelto]['marcas']);
        $this->assertNotNull($porId[$resuelto]['depurado_en']);
        $this->assertSame('b@example.com', $porId[$pendiente]['contacto']);
        $this->assertSame(['recibido', 'retirado'], array_column($porId[$resuelto]['eventos'], 'estado'));
        $this->assertTrue($repo->retirado('persona', 6128473105), 'the page stays withdrawn');
    }

    public function testAnEmailIsShownAsItsFirstCharacterAndItsDomain(): void
    {
        $this->assertSame('a***@example.com', RetiroRepository::enmascarar('ana@example.com'));
        $this->assertSame('p***@mail.example.org', RetiroRepository::enmascarar('p.q@mail.example.org'));
        $this->assertSame('á***@example.com', RetiroRepository::enmascarar('ánimo@example.com'), 'a multibyte first character is not cut in half');
        $this->assertSame('x***@example.com', RetiroRepository::enmascarar('x@example.com'));
        $this->assertSame('***', RetiroRepository::enmascarar('sin-arroba'), 'not an address: nothing of it is shown');
        $this->assertSame('***', RetiroRepository::enmascarar('@example.com'));
        $this->assertSame('***', RetiroRepository::enmascarar(''), 'a purged pedido has no address');
    }

    #[DataProvider('drivers')]
    public function testTodosListsEveryPendingOneAndOnlyTheNewestDecidedOnes(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $base = strtotime('2026-01-01 12:00:00');
        $resueltos = [];
        foreach ([0, 1, 2, 3] as $dia) {
            $n = $repo->crear('persona', 6128473105, 'otro', "Pedido {$dia}.", 'a@example.com', null, $base + $dia * 86400);
            $repo->decidir($n, 'rechazar', "Nota {$dia}.");
            $resueltos[] = $n;
        }
        $pendiente = $repo->crear('grupo', 582317, 'otro', 'Espera.', 'b@example.com', null, $base - 86400);

        $todos = $repo->todos(2);

        $this->assertSame([$pendiente, $resueltos[3], $resueltos[2]], array_map('intval', array_column($todos, 'id')), 'pending first, then the newest two');
        $this->assertSame(['recibido'], array_column($todos[0]['eventos'], 'estado'));
        $this->assertSame(['recibido', 'rechazado'], array_column($todos[1]['eventos'], 'estado'));
        $this->assertSame('Nota 3.', $todos[1]['eventos'][1]['nota'], 'each pedido gets its own events, not its neighbour\'s');
        $this->assertCount(5, $repo->todos(), 'the default shows them all while there are few');
        $this->assertCount(1, $repo->todos(0), 'zero decided ones leaves the pending one');
    }

    #[DataProvider('drivers')]
    public function testCrearTakesTheTimeItIsGivenForThePedidoAndItsFirstEvent(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);

        $n = $repo->crear('persona', 6128473105, 'otro', 'Hola.', 'a@example.com', null, strtotime('2026-03-04 05:06:07'));

        $this->assertSame('2026-03-04 05:06:07', (string)$db->fetchValue('SELECT creado_en FROM pedidos_retiro WHERE id = ?', [$n]));
        $this->assertSame('2026-03-04 05:06:07', (string)$db->fetchValue('SELECT ocurrido_en FROM pedido_retiro_eventos WHERE pedido_id = ?', [$n]));
        $this->assertSame([$n], array_column($repo->pendientes(strtotime('2026-03-04 07:06:07')), 'id'));
        $this->assertSame(2, $repo->pendientes(strtotime('2026-03-04 07:06:07'))[0]['horas']);
    }

    #[DataProvider('drivers')]
    public function testAvisarNuevosClaimsEachPendingOrHiddenPedidoOnceAndNoOther(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $primero = $repo->crear('persona', 6128473105, 'me_nombra', 'Uno.', 'a@example.com', null, strtotime('2026-05-01 10:00:00'));
        $oculto = $repo->crear('grupo', 582317, 'otro', 'Dos.', 'b@example.com', null, strtotime('2026-05-01 11:00:00'));
        $repo->decidir($oculto, 'ocultar', null);
        $resuelto = $repo->crear('registro', 81372002, 'otro', 'Tres.', 'c@example.com', null, strtotime('2026-05-01 12:00:00'));
        $repo->decidir($resuelto, 'rechazar', null);

        $nuevos = $repo->avisarNuevos(strtotime('2026-05-02 08:00:00'));

        $this->assertSame([$primero, $oculto], array_column($nuevos, 'id'), 'oldest first; one already decided needs no alert');
        $this->assertSame(['pendiente', 'oculto'], array_column($nuevos, 'estado'));
        $this->assertSame([], $repo->avisarNuevos(), 'each pedido is announced once');
        $this->assertSame('2026-05-02 08:00:00', (string)$db->fetchValue('SELECT avisado_en FROM pedidos_retiro WHERE id = ?', [$primero]));

        $despues = $repo->crear('persona', 6128473101, 'familiar', 'Cuatro.', 'd@example.com');
        $this->assertSame([$despues], array_column($repo->avisarNuevos(), 'id'), 'only what arrived since');
        $this->assertSame(['id', 'tipo', 'recurso_id', 'motivo', 'estado', 'creado_en'], array_keys($nuevos[0]), 'nothing about who asked nor what they wrote');
    }

    public function testThePedidosThatWereThereBeforeTheMigrationAreNotAnnouncedAsNew(): void
    {
        $sitio = sys_get_temp_dir() . '/migraciones-avisados-' . getmypid();
        $dir = $sitio . '/migrations';
        @mkdir($dir, 0777, true);
        $origen = dirname(__DIR__, 3) . '/database/genealogy/migrations';
        foreach (glob($origen . '/*.sql') ?: [] as $archivo) {
            if (!str_contains($archivo, '012_')) {
                copy($archivo, $dir . '/' . basename($archivo));
            }
        }
        $db = new \App\Support\Datos\Database('sqlite::memory:');
        $migrar = fn() => (new \App\Support\Datos\Migrator($db, $sitio, 'genealogy'))->migrate();
        try {
            $migrar();
            $db->execute("INSERT INTO pedidos_retiro (id, tipo, recurso_id, motivo, detalle, contacto, creado_en) VALUES (1, 'persona', 6128473105, 'otro', 'x', 'a@example.com', '2026-01-02 03:04:05')");

            copy($origen . '/012_pedidos_retiro_avisados.sql', $dir . '/012_pedidos_retiro_avisados.sql');
            $migrar();

            $this->assertSame('2026-01-02 03:04:05', (string)$db->fetchValue('SELECT avisado_en FROM pedidos_retiro WHERE id = 1'), 'stamped with its arrival');
            $this->assertSame([], (new RetiroRepository($db))->avisarNuevos(), 'the daily reminder already covers the old ones');
        } finally {
            array_map('unlink', glob($dir . '/*') ?: []);
            @rmdir($dir);
            @rmdir($sitio);
        }
    }

    #[DataProvider('drivers')]
    public function testOcultosSinDecidirListsOnlyTheHiddenOnesOldestFirstWithTheirDays(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $repo = new RetiroRepository($db);
        $viejo = $repo->crear('persona', 6128473105, 'otro', 'Uno.', 'a@example.com', null, strtotime('2026-01-01 10:00:00'));
        $nuevo = $repo->crear('grupo', 582317, 'otro', 'Dos.', 'b@example.com', null, strtotime('2026-01-01 11:00:00'));
        $pendiente = $repo->crear('registro', 81372002, 'otro', 'Tres.', 'c@example.com', null, strtotime('2026-01-01 12:00:00'));
        $retirado = $repo->crear('persona', 6128473101, 'otro', 'Cuatro.', 'd@example.com', null, strtotime('2026-01-01 13:00:00'));
        $repo->decidir($viejo, 'ocultar', null);
        $repo->decidir($nuevo, 'ocultar', null);
        $repo->decidir($retirado, 'retirar', null);
        $db->execute('UPDATE pedido_retiro_eventos SET ocurrido_en = ? WHERE pedido_id = ? AND estado = ?', ['2026-01-05 00:00:00', $viejo, 'oculto']);
        $db->execute('UPDATE pedido_retiro_eventos SET ocurrido_en = ? WHERE pedido_id = ? AND estado = ?', ['2026-01-20 00:00:00', $nuevo, 'oculto']);

        $ocultos = $repo->ocultosSinDecidir(strtotime('2026-02-04 00:00:00'));

        $this->assertSame([$viejo, $nuevo], array_column($ocultos, 'id'), 'only the hidden ones (not the pending nor the withdrawn), the longest hidden first');
        $this->assertSame([30, 15], array_column($ocultos, 'dias'));
        $this->assertSame(['id', 'tipo', 'recurso_id', 'motivo', 'desde', 'dias'], array_keys($ocultos[0]), 'nothing about who asked nor what they wrote');
        $this->assertNotContains($pendiente, array_column($ocultos, 'id'));
        $repo->decidir($viejo, 'rechazar', null);
        $this->assertSame([$nuevo], array_column($repo->ocultosSinDecidir(), 'id'), 'one decided leaves the list');
    }
}
