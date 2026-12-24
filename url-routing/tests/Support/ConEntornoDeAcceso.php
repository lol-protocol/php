<?php

declare(strict_types=1);

namespace Tests\Support;

/** Las pruebas del acceso empiezan y terminan sin claves en el entorno, sin credenciales en el pedido y sin sesión. */
trait ConEntornoDeAcceso
{
    protected function setUp(): void
    {
        $this->limpiar();
    }

    protected function tearDown(): void
    {
        $this->limpiar();
    }

    protected function limpiar(): void
    {
        putenv('OWNER_TOKEN');
        putenv('REVISOR_TOKEN');
        unset($_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REDIRECT_HTTP_AUTHORIZATION'], $_SERVER['PHP_AUTH_PW'], $_SESSION);
        http_response_code(200);
    }
}
