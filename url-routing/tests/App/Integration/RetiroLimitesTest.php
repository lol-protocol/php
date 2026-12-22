<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** Pedidos de retiro de extremo a extremo: los topes por hora y por página, y el campo señuelo que descarta al bot. */
final class RetiroLimitesTest extends PruebaDeRetiro
{

    public function testAVisitorCanOnlySendSomePedidosPerHour(): void
    {
        $entorno = ['TEST_REMOTE_ADDR' => '198.51.100.7-' . bin2hex(random_bytes(4)), 'RETIRO_MAX_POR_HORA' => '2'];
        [$sid, $token] = $this->formulario(self::PEDIR);
        $enviar = fn() => $this->pedir(self::PEDIR, 'POST', $this->pedidoValido($token), $sid, env: $entorno)[0];

        $this->assertSame(303, $enviar());
        $this->assertSame(303, $enviar());
        $antes = (int)$this->db()->fetchValue('SELECT COUNT(*) FROM pedidos_retiro');
        $this->assertSame(429, $enviar(), 'the third in the hour');
        $this->assertSame($antes, (int)$this->db()->fetchValue('SELECT COUNT(*) FROM pedidos_retiro'), 'the refused one was not stored');
        $this->assertSame(303, $this->pedir(self::PEDIR, 'POST', $this->pedidoValido($token), $sid,
            env: ['TEST_REMOTE_ADDR' => '198.51.100.8-' . bin2hex(random_bytes(4)), 'RETIRO_MAX_POR_HORA' => '2'])[0], 'another visitor is not affected');
    }

    /** RETIRO_MAX_POR_HORA=0 closes the form (429): it used to reach min([]), a ValueError, and answer 500. */
    public function testALimitOfZeroClosesTheForm(): void
    {
        $entorno = ['TEST_REMOTE_ADDR' => '198.51.100.9-' . bin2hex(random_bytes(4)), 'RETIRO_MAX_POR_HORA' => '0'];
        [$sid, $token] = $this->formulario(self::PEDIR);
        $antes = (int)$this->db()->fetchValue('SELECT COUNT(*) FROM pedidos_retiro');

        $this->assertSame(429, $this->pedir(self::PEDIR, 'POST', $this->pedidoValido($token), $sid, env: $entorno)[0]);
        $this->assertSame($antes, (int)$this->db()->fetchValue('SELECT COUNT(*) FROM pedidos_retiro'));
    }

    public function testAPageStopsTakingPedidosWhenManyAreWaiting(): void
    {
        $repo = new \App\Repositories\Genealogy\RetiroRepository($this->db());
        for ($i = 0; $i < 3; $i++) {
            $repo->crear('grupo', 582317, 'otro', 'x', "p{$i}@example.com");
        }
        [$sid, $token] = $this->formulario('/r/582317/');
        $this->assertSame(429, $this->pedir('/r/582317/', 'POST', $this->pedidoValido($token), $sid, env: ['RETIRO_MAX_PENDIENTES' => '3'])[0]);
        $this->assertSame(303, $this->pedir('/r/582317/', 'POST', $this->pedidoValido($token), $sid, env: ['RETIRO_MAX_PENDIENTES' => '4'])[0], 'under the limit');
    }

    /** A cap of 0 closes the page (every count is >= 0): the same meaning as 0 per hour, and no error. */
    public function testAPendingCapOfZeroClosesThePage(): void
    {
        [$sid, $token] = $this->formulario('/r/582317/');

        $this->assertSame(429, $this->pedir('/r/582317/', 'POST', $this->pedidoValido($token), $sid, env: ['RETIRO_MAX_PENDIENTES' => '0'])[0]);
    }

    public function testTheDecoyFieldDiscardsTheBotWithoutSayingSo(): void
    {
        [, $form] = $this->pedir(self::PEDIR);
        $this->assertStringContainsString('name="sitio_web"', $form);
        $this->assertStringContainsString('aria-hidden="true"', $form);

        [$sid, $token] = $this->formulario(self::PEDIR);
        $antes = (int)$this->db()->fetchValue('SELECT COUNT(*) FROM pedidos_retiro');
        $this->assertSame(303, $this->pedir(self::PEDIR, 'POST', ['sitio_web' => 'http://spam.example'] + $this->pedidoValido($token), $sid)[0], 'the same answer a person gets');
        $this->assertSame($antes, (int)$this->db()->fetchValue('SELECT COUNT(*) FROM pedidos_retiro'), 'nothing stored');
    }
}
