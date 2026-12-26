<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** bin/pedidos-retiro.php as cron runs it: what it lists, what it hides and how it exits. */
final class PedidosRetiroCliTest extends PruebaDePedidosRetiroCli
{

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
        $this->db->ejecutar("UPDATE pedidos_retiro SET recurso_id = 6128473101 WHERE id = ?", [$tarde]);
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

        $this->db->ejecutar('UPDATE pedidos_retiro SET creado_en = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 30 * 3600), $a_tiempo]);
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
        $this->db->ejecutar('UPDATE pedidos_retiro SET recurso_id = 6128473101 WHERE id = ?', [$tarde]);
        $a_tiempo = $this->pedido(3);

        [, $salida] = $this->correr(['--ocultar', '--solo-ocultados']);
        $this->assertStringContainsString("n.º {$tarde}", $salida);
        $this->assertStringContainsString("n.º {$a_tiempo}", $salida, 'the listing is the same one: what is still waiting goes along with what was hidden');

        $this->assertSame([0, '', ''], $this->correr(['--ocultar', '--solo-ocultados']), 'and then silence again');
    }
}
