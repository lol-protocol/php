<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** bin/persona.php: acceso, supresión con y sin --confirmar y sus errores. */
final class PersonaCliTest extends PruebaDePersonaCli
{

    public function testAccessPrintsWhatIsHeldAsJsonAndChangesNothing(): void
    {
        [$codigo, $salida, $error] = $this->correr('acceso', (string)self::ELLA);

        $this->assertSame([0, ''], [$codigo, $error]);
        $datos = json_decode($salida, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Rosa Elena', $datos['persona']['nombres']);
        $this->assertSame(1, $datos['familiares']['hijos']);
        $this->assertSame(412979601, (int)$datos['sucesos'][0]['id']);
        $this->assertSame([7], array_map('intval', array_column($datos['pedidos_de_retiro'], 'id')));
        $this->assertArrayHasKey('generado_en', $datos);
        $this->assertStringNotContainsString('ella@example.com', $salida, 'who asked for a retiro is the requester\'s data');
        $this->assertStringContainsString('Rosa Elena', $salida, 'unicode and accents are printed as they are');
        $this->assertTrue($this->existe(self::ELLA));
    }

    public function testWithoutConfirmarItOnlyShowsWhatItWouldRemove(): void
    {
        [$codigo, $salida] = $this->correr('suprimir', (string)self::ELLA);

        $this->assertSame(0, $codigo);
        $this->assertStringContainsString('Persona ' . self::ELLA . ': Rosa Elena Quintana Soto', $salida);
        $this->assertStringContainsString('sucesos_que_se_borran: 1', $salida);
        $this->assertStringContainsString('hijos_que_pierden_el_enlace: 1', $salida);
        $this->assertStringContainsString('sucesos.descripcion: 1 (ids 412979601)', $salida, 'the free text that names her, to read by hand');
        $this->assertStringContainsString('registros.titulo: 1 (ids 97960101)', $salida);
        $this->assertStringContainsString('Nada cambió', $salida);
        $this->assertTrue($this->existe(self::ELLA));
        $this->assertSame(0, (int)$this->db->fetchValue('SELECT COUNT(*) FROM supresiones_persona'));
    }

    public function testConfirmarErasesHerRecordsItAndClosesThePedido(): void
    {
        [$codigo, $salida, $error] = $this->correr('suprimir', (string)self::ELLA, '--pedido=7', '--confirmar');

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertStringContainsString('Suprimida', $salida);
        $this->assertStringContainsString('El pedido 7 quedó como «retirado»', $salida);
        $this->assertStringContainsString('php bin/persona.php reaplicar --confirmar', $salida, 'how to redo it after restoring a backup');
        $this->assertFalse($this->existe(self::ELLA));
        $this->assertTrue($this->existe(self::HIJO));
        $this->assertSame(7, (int)$this->db->fetchValue('SELECT pedido_id FROM supresiones_persona WHERE id = ?', [self::ELLA]));

        $pedido = $this->db->fetchOne('SELECT estado FROM pedidos_retiro WHERE id = 7');
        $this->assertSame('retirado', $pedido['estado']);
        $evento = $this->db->fetchOne("SELECT estado, nota FROM pedido_retiro_eventos WHERE pedido_id = 7 AND estado = 'retirado'");
        $this->assertStringContainsString('Datos de la persona suprimidos el ' . date('Y-m-d'), (string)$evento['nota']);
        $this->assertStringContainsString('registros.titulo: 1 (ids 97960101)', $salida, 'the record that still names her is listed: it stays');
        $this->assertStringNotContainsString('sucesos.descripcion', $salida, 'the event that named her was only hers and went with her');
    }

    public function testAPersonaThatDoesNotExistExitsWithOne(): void
    {
        foreach ([['acceso', '6128479777'], ['suprimir', '6128479777', '--confirmar']] as $args) {
            [$codigo, $salida, $error] = $this->correr(...$args);

            $this->assertSame(1, $codigo, implode(' ', $args));
            $this->assertSame('', $salida);
            $this->assertStringContainsString('No existe la persona 6128479777', $error);
        }
    }

    public function testAPedidoAboutSomeoneElseIsRefusedAndNothingChanges(): void
    {
        $this->db->execute("INSERT INTO pedidos_retiro (id, tipo, recurso_id, motivo, detalle, contacto, estado, creado_en) VALUES (8, 'suceso', 412979601, 'otro', 'x', 'x@example.com', 'pendiente', ?)", [date('Y-m-d H:i:s')]);

        [$codigo, , $error] = $this->correr('suprimir', (string)self::ELLA, '--pedido=8', '--confirmar');

        $this->assertSame(1, $codigo);
        $this->assertStringContainsString('El pedido de retiro 8 no es sobre la persona', $error);
        $this->assertTrue($this->existe(self::ELLA));
    }
}
