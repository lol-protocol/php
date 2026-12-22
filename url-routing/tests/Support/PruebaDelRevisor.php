<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Seguridad\AccessPolicy\Recuerdo;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas del revisor de exclusiones (REVISOR_TOKEN): los dos tokens de prueba, el entorno
 * limpio antes y después de cada prueba, y cómo se arma cada credencial.
 */
abstract class PruebaDelRevisor extends TestCase
{
    protected const OWNER = 'token-del-propietario-0123456789';
    protected const REVISOR = 'token-del-revisor-0123456789ab';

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

    protected function configurar(?string $owner, ?string $revisor): void
    {
        $owner === null ? putenv('OWNER_TOKEN') : putenv('OWNER_TOKEN=' . $owner);
        $revisor === null ? putenv('REVISOR_TOKEN') : putenv('REVISOR_TOKEN=' . $revisor);
    }

    protected static function basic(string $clave): string
    {
        return 'Basic ' . base64_encode("cualquiera:{$clave}");
    }

    protected static function bearer(string $clave): string
    {
        return "Bearer {$clave}";
    }

    protected function codigo(string $cuerpo): int
    {
        $this->assertNotSame('', $cuerpo);

        return (int)http_response_code();
    }

    /** @return array{marca: string, inicio: int, ultima: int} */
    protected static function recuerdo(string $token, int $inicio, int $ultima, string $clave = 'propietario'): array
    {
        return ['marca' => Recuerdo::marca($token, $clave), 'inicio' => $inicio, 'ultima' => $ultima];
    }
}
