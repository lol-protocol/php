<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\RetiroRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabases;

/** Pedidos de retiro: los que esperan, los que se ocultan al vencer el plazo y la depuración de los resueltos. */
final class RetiroPlazosRepositoryTest extends PruebaDeRetiroRepository
{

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
}
