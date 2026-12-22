<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** bin/pedidos-retiro.php --depurar, and the whole life of a pedido as cron and the owner live it. */
final class PedidosRetiroDepurarCliTest extends PruebaDePedidosRetiroCli
{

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
}
