<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** Pedidos de retiro de extremo a extremo: el formulario está en cada página y un pedido enviado espera al propietario sin ocultar nada. */
final class RetiroTest extends PruebaDeRetiro
{

    public function testEveryPageOfAResourceLinksToTheForm(): void
    {
        $this->assertStringContainsString('href="' . self::PEDIR . '"', $this->pedir(self::JUAN)[1]);
        $this->assertStringContainsString('href="/r/6128473105/"', $this->pedir('/6128473105/4/')[1], 'an action of the persona too');
        $this->assertStringContainsString('href="/r/582317/"', $this->pedir('/582317/')[1], 'a surname');
        $this->assertStringNotContainsString('href="/r/', $this->pedir('/')[1], 'not the home page');
        $this->assertStringNotContainsString('href="/r/', $this->pedir('/9999999999/')[1], 'not a 404');
    }

    public function testTheFormIsOnlyForPagesAVisitorCanSee(): void
    {
        [$codigo, $body] = $this->pedir(self::PEDIR);
        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('Pedir el retiro de una página', $body);
        $this->assertStringContainsString('name="contacto"', $body);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $body);

        foreach (['/r/9999999999/', '/r/abc/', '/r/', '/r/6128473105/1/', '/r/123/'] as $uri) {
            $this->assertSame(404, $this->pedir($uri)[0], $uri);
        }
        $this->assertSame(405, $this->pedir(self::PEDIR, 'PUT')[0]);
    }

    public function testASentPedidoWaitsForTheOwnerAndHidesNothing(): void
    {
        [$sid, $token] = $this->formulario(self::PEDIR);

        $this->assertSame(403, $this->pedir(self::PEDIR, 'POST', ['csrf_token' => 'x'] + $this->pedidoValido($token), $sid)[0], 'wrong token');
        foreach (['motivo' => 'cualquiera', 'detalle' => '   ', 'contacto' => 'no-es-un-correo'] as $campo => $malo) {
            [$codigo, $body] = $this->pedir(self::PEDIR, 'POST', [$campo => $malo] + $this->pedidoValido($token), $sid);
            $this->assertSame(422, $codigo, $campo);
            $this->assertStringContainsString('role="alert"', $body, $campo);
        }
        $this->assertSame(422, $this->pedir(self::PEDIR, 'POST', ['detalle' => str_repeat('a', 2001)] + $this->pedidoValido($token), $sid)[0]);
        $this->assertSame(0, (int)$this->db()->fetchValue('SELECT COUNT(*) FROM pedidos_retiro'), 'none of them was stored');

        $this->assertSame(303, $this->pedir(self::PEDIR, 'POST', $this->pedidoValido($token), $sid)[0]);
        $pedido = $this->db()->fetchOne('SELECT * FROM pedidos_retiro ORDER BY id DESC LIMIT 1');
        $this->assertSame(['persona', 6128473105, 'me_nombra', 'pendiente', 'ana@example.com'],
            [$pedido['tipo'], (int)$pedido['recurso_id'], $pedido['motivo'], $pedido['estado'], $pedido['contacto']]);
        $this->assertSame('recibido', $this->db()->fetchValue('SELECT estado FROM pedido_retiro_eventos WHERE pedido_id = ?', [$pedido['id']]));
        $this->assertSame(200, $this->pedir(self::JUAN)[0], 'receiving a pedido hides nothing by itself');
        $this->assertStringNotContainsString('ana@example.com', $this->registro(), 'the log never names who asked');
    }
}
