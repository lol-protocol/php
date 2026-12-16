<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use PHPUnit\Framework\TestCase;
use Tests\Support\ComandoDePrueba;

/** bin/pedidos-retiro.php as cron runs it: a real subprocess, a real SQLite file, and its exit code. */
class PedidosRetiroCliTest extends TestCase
{
    use ComandoDePrueba;

    private string $archivo;
    private Database $db;
    private RetiroRepository $repo;

    protected function setUp(): void
    {
        $this->archivo = tempnam(sys_get_temp_dir(), 'pedidos_cli_') . '.sqlite';
        $this->db = new Database('sqlite:' . $this->archivo);
        (new Migrator($this->db, dirname(__DIR__, 3) . '/database/genealogy', 'genealogy'))->migrate();
        $this->repo = new RetiroRepository($this->db);
    }

    protected function tearDown(): void
    {
        foreach ([$this->archivo, $this->archivo . '-wal', $this->archivo . '-shm'] as $f) {
            @unlink($f);
        }
        @unlink(substr($this->archivo, 0, -7));
    }

    /** @param list<string> $php options for the php binary itself (-d ...) @return array{0: int, 1: string, 2: string} exit code, stdout, stderr */
    private function correr(array $args = [], array $env = [], array $php = []): array
    {
        return $this->ejecutarComando('pedidos-retiro', $args, $env + ['DB_DSN_GENEALOGY' => 'sqlite:' . $this->archivo], $php);
    }

    private function pedido(int $horas, string $detalle = 'Es falso.', string $contacto = 'quien@example.com'): int
    {
        $numero = $this->repo->crear('persona', 6128473105, 'me_nombra', $detalle, $contacto);
        $this->db->execute('UPDATE pedidos_retiro SET creado_en = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - $horas * 3600), $numero]);

        return $numero;
    }

    public function testSaysNothingWhenNothingWaits(): void
    {
        [$codigo, $salida, $error] = $this->correr();

        $this->assertSame([0, '', ''], [$codigo, $salida, $error], 'cron mails whatever is printed: silence means nothing to say');
    }

    public function testListsWhatWaitsWithoutWhoAskedNorWhatTheyWrote(): void
    {
        $numero = $this->pedido(5, 'Mi dirección es Calle Falsa 123.', 'secreto@example.com');

        [$codigo, $salida] = $this->correr();

        $this->assertSame(0, $codigo, 'on time: nothing is late');
        $this->assertStringContainsString('1 pedido de retiro espera respuesta (plazo: 24 h)', $salida);
        $this->assertStringContainsString("n.º {$numero}  persona 6128473105  «Habla de mí»  espera hace 5 h", $salida);
        $this->assertStringContainsString('/0/3/', $salida);
        $this->assertStringNotContainsString('secreto@example.com', $salida);
        $this->assertStringNotContainsString('Calle Falsa', $salida);
        $this->assertStringNotContainsString('VENCIDO', $salida);
    }

    public function testALatePedidoMakesTheExitCodeOneAndHidesNothing(): void
    {
        $numero = $this->pedido(30);

        [$codigo, $salida] = $this->correr();

        $this->assertSame(1, $codigo);
        $this->assertStringContainsString("n.º {$numero}", $salida);
        $this->assertStringContainsString('espera hace 1 d 6 h  VENCIDO', $salida);
        $this->assertFalse($this->repo->retirado('persona', 6128473105), 'without --ocultar it only tells');
    }

    public function testOcultarHidesTheLateOnesAndLeavesTheOthers(): void
    {
        $tarde = $this->pedido(30);
        $this->db->execute("UPDATE pedidos_retiro SET recurso_id = 6128473101 WHERE id = ?", [$tarde]);
        $a_tiempo = $this->pedido(3);

        [$codigo, $salida] = $this->correr(['--ocultar']);

        $this->assertSame(0, $codigo, 'what was late is now hidden, and nothing late is left');
        $this->assertStringContainsString('2 pedidos de retiro esperan respuesta', $salida);
        $this->assertStringContainsString('VENCIDO: oculto automáticamente', $salida);
        $this->assertTrue($this->repo->retirado('persona', 6128473101));
        $this->assertFalse($this->repo->retirado('persona', 6128473105), 'the one on time is still shown');

        [$segundoCodigo, $segundaSalida] = $this->correr(['--ocultar']);
        $this->assertSame(0, $segundoCodigo);
        $this->assertStringContainsString('1 pedido de retiro espera respuesta', $segundaSalida, 'only the one on time is still waiting');
        $this->assertStringContainsString("n.º {$a_tiempo}", $segundaSalida);
    }

    public function testSoloOcultadosStaysSilentUntilItHidesSomething(): void
    {
        $a_tiempo = $this->pedido(3);

        [$codigo, $salida, $error] = $this->correr(['--ocultar', '--solo-ocultados']);
        $this->assertSame([0, '', ''], [$codigo, $salida, $error], 'a pedido on time is not news for a job that runs every half hour');

        $this->db->execute('UPDATE pedidos_retiro SET creado_en = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 30 * 3600), $a_tiempo]);
        [$codigo, $salida] = $this->correr(['--ocultar', '--solo-ocultados']);
        $this->assertSame(0, $codigo);
        $this->assertStringContainsString("n.º {$a_tiempo}", $salida);
        $this->assertStringContainsString('VENCIDO: oculto automáticamente', $salida, 'the run that hid it says so');
        $this->assertTrue($this->repo->retirado('persona', 6128473105));

        [$codigo, $salida, $error] = $this->correr(['--ocultar', '--solo-ocultados']);
        $this->assertSame([0, '', ''], [$codigo, $salida, $error], 'the next run has nothing new to say');
    }

    public function testSoloOcultadosKeepsOtherPedidosOutOfTheMailUntilTheyAreLate(): void
    {
        $tarde = $this->pedido(30);
        $this->db->execute('UPDATE pedidos_retiro SET recurso_id = 6128473101 WHERE id = ?', [$tarde]);
        $a_tiempo = $this->pedido(3);

        [, $salida] = $this->correr(['--ocultar', '--solo-ocultados']);
        $this->assertStringContainsString("n.º {$tarde}", $salida);
        $this->assertStringContainsString("n.º {$a_tiempo}", $salida, 'the listing is the same one: what is still waiting goes along with what was hidden');

        $this->assertSame([0, '', ''], $this->correr(['--ocultar', '--solo-ocultados']), 'and then silence again');
    }

    public function testTheDeadlineComesFromTheFlagOrTheEnvironment(): void
    {
        $this->pedido(5);

        $this->assertSame(0, $this->correr()[0], '5 hours is on time for the default 24');
        $this->assertSame(1, $this->correr(['--horas=4'])[0], 'late for 4');
        $this->assertSame(1, $this->correr([], ['RETIRO_PLAZO_HORAS' => '2'])[0], 'late for the environment\'s 2');
        $this->assertSame(0, $this->correr(['--horas=48'], ['RETIRO_PLAZO_HORAS' => '2'])[0], 'the flag wins');
    }

    public function testRefusesWhatItDoesNotUnderstand(): void
    {
        foreach ([['--horas=0'], ['--horas=abc'], ['--horas=9000'], ['--horas'], ['--ocultar=si'], ['--solo-ocultados'], ['hola']] as $args) {
            [$codigo, $salida, $error] = $this->correr($args);

            $this->assertSame(2, $codigo, implode(' ', $args));
            $this->assertSame('', $salida, implode(' ', $args));
            $this->assertStringContainsString('Uso: php bin/pedidos-retiro.php', $error, implode(' ', $args));
        }
    }

    public function testSaysSoWhenTheDatabaseIsNotMigrated(): void
    {
        $vacia = tempnam(sys_get_temp_dir(), 'pedidos_vacia_') . '.sqlite';
        try {
            [$codigo, $salida, $error] = $this->correr([], ['DB_DSN_GENEALOGY' => 'sqlite:' . $vacia]);
        } finally {
            @unlink($vacia);
            @unlink(substr($vacia, 0, -7));
        }

        $this->assertSame(2, $codigo);
        $this->assertSame('', $salida);
        $this->assertStringContainsString('bin/migrate.php genealogy', $error);
    }

    /** A resolved pedido whose last event happened $meses months ago. */
    private function resuelto(string $decision, int $meses): int
    {
        $numero = $this->pedido(1, 'Mi dirección es Calle Falsa 123.', 'secreto@example.com');
        $this->repo->decidir($numero, $decision, 'Listo.');
        $fecha = date('Y-m-d H:i:s', strtotime("-{$meses} months"));
        $this->db->execute('UPDATE pedido_retiro_eventos SET ocurrido_en = ? WHERE pedido_id = ?', [$fecha, $numero]);

        return $numero;
    }

    public function testDepurarDoesNothingWithoutTheFlag(): void
    {
        $numero = $this->resuelto('retirar', 24);

        [$codigo, $salida] = $this->correr();

        $this->assertSame([0, ''], [$codigo, $salida]);
        $this->assertSame('secreto@example.com', $this->db->fetchValue('SELECT contacto FROM pedidos_retiro WHERE id = ?', [$numero]));
    }

    public function testDepurarErasesOnlyOldResolvedPedidosAndPrintsACount(): void
    {
        $viejo = $this->resuelto('retirar', 13);
        $rechazado = $this->resuelto('rechazar', 13);
        $reciente = $this->resuelto('retirar', 2);
        $oculto = $this->resuelto('ocultar', 24);

        [$codigo, $salida, $error] = $this->correr(['--depurar']);

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertStringContainsString('2 pedidos resueltos hace más de 12 meses', $salida);
        $this->assertStringNotContainsString('secreto@example.com', $salida);
        foreach ([$viejo, $rechazado] as $n) {
            $fila = $this->db->fetchAll('SELECT detalle, contacto, marcas, depurado_en, estado FROM pedidos_retiro WHERE id = ?', [$n])[0];
            $this->assertSame(['', '', null], [$fila['detalle'], $fila['contacto'], $fila['marcas']]);
            $this->assertNotNull($fila['depurado_en']);
            $this->assertCount(2, $this->db->fetchAll('SELECT 1 FROM pedido_retiro_eventos WHERE pedido_id = ?', [$n]), 'the history stays');
        }
        foreach ([$reciente, $oculto] as $n) {
            $this->assertSame('secreto@example.com', $this->db->fetchValue('SELECT contacto FROM pedidos_retiro WHERE id = ?', [$n]));
        }

        [, $segunda] = $this->correr(['--depurar']);
        $this->assertStringNotContainsString('Se borraron', $segunda, 'nothing left to erase');
        $this->assertStringContainsString("n.º {$oculto}", $segunda, 'but the hidden one that nobody decided is still reminded');
    }

    public function testDepurarHonorsMesesAndRejectsBadValues(): void
    {
        $numero = $this->resuelto('retirar', 3);

        $this->correr(['--depurar', '--meses=6']);
        $this->assertSame('secreto@example.com', $this->db->fetchValue('SELECT contacto FROM pedidos_retiro WHERE id = ?', [$numero]));

        $this->correr(['--depurar', '--meses=2']);
        $this->assertSame('', $this->db->fetchValue('SELECT contacto FROM pedidos_retiro WHERE id = ?', [$numero]));

        [$codigo] = $this->correr(['--depurar', '--meses=0']);
        $this->assertSame(2, $codigo);
    }

    public function testTheWholeLifeOfAPedidoAsCronAndTheOwnerLiveIt(): void
    {
        $numero = $this->pedido(30, 'Mi dirección es Calle Falsa 123.', 'secreto@example.com');

        [$codigo, $salida] = $this->correr(['--ocultar', '--solo-ocultados', '--depurar']);
        $this->assertSame(0, $codigo);
        $this->assertStringContainsString('VENCIDO: oculto automáticamente', $salida, 'cron hid it and said so');
        $this->assertTrue($this->repo->retirado('persona', 6128473105));

        [, $salida] = $this->correr(['--depurar']);
        $this->assertStringNotContainsString('Se borraron', $salida, 'hidden is still under review: nothing is erased');
        $this->assertSame('secreto@example.com', $this->db->fetchValue('SELECT contacto FROM pedidos_retiro WHERE id = ?', [$numero]));

        $this->assertTrue($this->repo->decidir($numero, 'retirar', 'Se retira.'));
        [, $salida] = $this->correr(['--depurar']);
        $this->assertSame('', $salida, 'resolved today: kept for the retention period');

        $this->db->execute('UPDATE pedido_retiro_eventos SET ocurrido_en = ? WHERE pedido_id = ?', [date('Y-m-d H:i:s', strtotime('-13 months')), $numero]);
        [$codigo, $salida] = $this->correr(['--depurar']);
        $this->assertSame(0, $codigo);
        $this->assertStringContainsString('1 pedido resuelto hace más de 12 meses', $salida);

        $fila = $this->repo->todos()[0];
        $this->assertSame(['', ''], [$fila['detalle'], $fila['contacto']]);
        $this->assertSame(['recibido', 'oculto', 'retirado'], array_column($fila['eventos'], 'estado'), 'the history is what stays');
        $this->assertTrue($this->repo->retirado('persona', 6128473105), 'and the page stays withdrawn');
        [, $salida] = $this->correr(['--ocultar', '--depurar']);
        $this->assertSame('', $salida, 'a later run has nothing to say');
    }

    public function testACronWithAnotherPhpIniTimeZoneReadsTheSameWaitingTime(): void
    {
        date_default_timezone_set('UTC');
        $this->pedido(5);

        // Written here in UTC and read by a php whose ini says Auckland (+12/+13): unpinned, it would read 17 or 18 hours.
        [$codigo, $salida] = $this->correr([], [], ['-d', 'date.timezone=Pacific/Auckland']);

        $this->assertSame(0, $codigo, 'on time');
        $this->assertStringContainsString('espera hace 5 h', $salida);
    }

    public function testSoloNuevosIsSilentWhenNothingArrived(): void
    {
        [$codigo, $salida, $error] = $this->correr(['--solo-nuevos']);

        $this->assertSame([0, '', ''], [$codigo, $salida, $error], 'cron mails whatever is printed');
    }

    public function testSoloNuevosAnnouncesEachPedidoOnceWithoutWhoAskedNorWhatTheyWrote(): void
    {
        $numero = $this->pedido(1, 'Mi dirección es Calle Falsa 123.', 'secreto@example.com');

        [$codigo, $salida] = $this->correr(['--solo-nuevos']);

        $this->assertSame(0, $codigo);
        $this->assertStringContainsString('Llegó 1 pedido de retiro:', $salida);
        $this->assertStringContainsString("n.º {$numero}  persona 6128473105  «Habla de mí»", $salida);
        $this->assertStringContainsString('/0/3/', $salida);
        $this->assertStringNotContainsString('secreto@example.com', $salida);
        $this->assertStringNotContainsString('Calle Falsa', $salida);
        $this->assertSame([0, ''], array_slice($this->correr(['--solo-nuevos']), 0, 2), 'the next run has nothing new to say');

        $otro = $this->pedido(1);
        [, $tercera] = $this->correr(['--solo-nuevos']);
        $this->assertStringContainsString("n.º {$otro}", $tercera);
        $this->assertStringNotContainsString("n.º {$numero}", $tercera, 'only the one that arrived since');
    }

    public function testSoloNuevosDoesNotHideOrListOrChangeTheExitCode(): void
    {
        $tarde = $this->pedido(30);

        [$codigo, $salida] = $this->correr(['--solo-nuevos']);

        $this->assertSame(0, $codigo, 'late, but this job only announces');
        $this->assertStringNotContainsString('VENCIDO', $salida);
        $this->assertStringNotContainsString('espera hace', $salida, 'no listing of what waits: that is the daily one');
        $this->assertFalse($this->repo->retirado('persona', 6128473105), 'and it hides nothing');
        $this->assertSame('pendiente', $this->db->fetchValue('SELECT estado FROM pedidos_retiro WHERE id = ?', [$tarde]));
    }

    public function testSoloNuevosGoesAloneAndSaysSo(): void
    {
        foreach ([['--solo-nuevos', '--ocultar'], ['--solo-nuevos', '--depurar'], ['--solo-nuevos', '--horas=48']] as $argumentos) {
            [$codigo, , $error] = $this->correr($argumentos);

            $this->assertSame(2, $codigo, implode(' ', $argumentos));
            $this->assertStringContainsString('--solo-nuevos va solo', $error);
        }
    }

    public function testTheDailyRunRemindsOfTheHiddenPedidosNobodyDecided(): void
    {
        $numero = $this->pedido(1, 'Mi dirección es Calle Falsa 123.', 'secreto@example.com');
        $this->repo->decidir($numero, 'ocultar', 'Lo reviso.');
        $this->db->execute('UPDATE pedido_retiro_eventos SET ocurrido_en = ? WHERE pedido_id = ? AND estado = ?', [date('Y-m-d H:i:s', strtotime('-40 days')), $numero, 'oculto']);

        [$codigo, $salida] = $this->correr();

        $this->assertSame(0, $codigo, 'a reminder is not a failure: the exit code is only about what is late');
        $this->assertStringContainsString('1 pedido de retiro oculto sigue sin decidirse', $salida);
        $this->assertStringContainsString("n.º {$numero}  persona 6128473105  «Habla de mí»  oculto hace 40 d", $salida);
        $this->assertStringNotContainsString('más de 12 meses', $salida, 'not that old yet');
        $this->assertStringNotContainsString('secreto@example.com', $salida);
        $this->assertStringNotContainsString('Calle Falsa', $salida);
    }

    public function testAHiddenPedidoOlderThanTheRetentionSaysItsDataIsStillStored(): void
    {
        $numero = $this->pedido(1);
        $this->repo->decidir($numero, 'ocultar', null);
        $this->db->execute('UPDATE pedido_retiro_eventos SET ocurrido_en = ? WHERE pedido_id = ?', [date('Y-m-d H:i:s', strtotime('-14 months')), $numero]);

        [, $salida] = $this->correr();
        $this->assertStringContainsString('más de 12 meses: sus datos personales siguen guardados hasta que lo decidas', $salida);

        [, $conPlazo] = $this->correr(['--meses=24']);
        $this->assertStringNotContainsString('más de 24 meses', $conPlazo, 'the retention it is compared with is the one asked for');
    }

    public function testTheRunThatHidesAPedidoDoesNotListItTwice(): void
    {
        $this->pedido(30);

        [, $salida] = $this->correr(['--ocultar']);

        $this->assertSame(1, substr_count($salida, 'n.º 1 '), 'listed once, as hidden automatically, not again as undecided');
        $this->assertStringNotContainsString('sigue sin decidirse', $salida);
        $this->assertStringContainsString('1 pedido de retiro oculto sigue sin decidirse', $this->correr()[1], 'the next daily run does remind');
    }

    public function testTheJobThatRunsEveryHalfHourStaysSilentAboutOldHiddenPedidos(): void
    {
        $numero = $this->pedido(1);
        $this->repo->decidir($numero, 'ocultar', null);

        [$codigo, $salida, $error] = $this->correr(['--ocultar', '--solo-ocultados']);

        $this->assertSame([0, '', ''], [$codigo, $salida, $error], 'the reminder is the daily job\'s, not the half-hourly one');
    }

    public function testADecidedPedidoIsNoLongerReminded(): void
    {
        $numero = $this->pedido(1);
        $this->repo->decidir($numero, 'ocultar', null);
        $this->repo->decidir($numero, 'retirar', null);

        [$codigo, $salida, $error] = $this->correr();

        $this->assertSame([0, '', ''], [$codigo, $salida, $error]);
    }
}
