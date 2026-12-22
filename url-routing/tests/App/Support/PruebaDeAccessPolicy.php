<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\AccessPolicy;
use PHPUnit\Framework\TestCase;

/** Lo común de las pruebas de AccessPolicy: el token de prueba, el entorno limpio antes y después, y cómo se arma una cabecera Basic. */
abstract class PruebaDeAccessPolicy extends TestCase
{
    protected const TOKEN = 'token-de-prueba-0123456789';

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
        unset($_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REDIRECT_HTTP_AUTHORIZATION'], $_SERVER['PHP_AUTH_PW']);
        http_response_code(200);
    }

    protected static function basic(string $usuario, string $clave): string
    {
        return 'Basic ' . base64_encode("{$usuario}:{$clave}");
    }
}
