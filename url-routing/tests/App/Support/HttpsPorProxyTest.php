<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\HttpSecurityHeaders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * X-Forwarded-Proto counts only from a proxy of TRUSTED_PROXIES: from anyone else it is something they typed.
 */
final class HttpsPorProxyTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $servidor;

    protected function setUp(): void
    {
        $this->servidor = $_SERVER;
        unset($_SERVER['HTTPS'], $_SERVER['SERVER_PORT']);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->servidor;
        putenv('TRUSTED_PROXIES');
    }

    /** @return array<string, array{string, string, string, bool}> */
    public static function peticiones(): array
    {
        return [
            'proxy de confianza que dice https' => ['10.0.0.1', '10.0.0.1', 'https', true],
            'proxy de confianza que dice http' => ['10.0.0.1', '10.0.0.1', 'http', false],
            'un visitante cualquiera' => ['10.0.0.1', '203.0.113.9', 'https', false],
            'sin proxies configurados' => ['', '10.0.0.1', 'https', false],
        ];
    }

    #[DataProvider('peticiones')]
    public function testForwardedProtoCountsOnlyFromATrustedProxy(string $confiables, string $quien, string $proto, bool $esHttps): void
    {
        putenv("TRUSTED_PROXIES={$confiables}");
        $_SERVER['REMOTE_ADDR'] = $quien;
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = $proto;

        $this->assertSame($esHttps, HttpSecurityHeaders::esHttps());
    }
}
