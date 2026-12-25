<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\RateLimiter;

/** RateLimiter: de dónde sale la IP del cliente, y cuándo se confía en las cabeceras reenviadas. */
final class RateLimiterIpTest extends PruebaDeRateLimiter
{

    private function clientIpWith(array $server, string $trustedProxies = ''): string
    {
        $original = $_SERVER;
        putenv('TRUSTED_PROXIES=' . $trustedProxies);
        $_SERVER = $server;

        try {
            return RateLimiter::getInstance()->ipDelCliente();
        } finally {
            $_SERVER = $original;
            putenv('TRUSTED_PROXIES');
        }
    }

    public function testForwardedHeadersAreIgnoredWithoutTrustedProxy(): void
    {
        $ip = $this->clientIpWith([
            'REMOTE_ADDR' => '198.51.100.7',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.5',
            'HTTP_CLIENT_IP' => '203.0.113.9',
        ]);

        $this->assertSame('198.51.100.7', $ip);
    }

    public function testForwardedForIsUsedWhenPeerIsTrustedProxy(): void
    {
        $ip = $this->clientIpWith(
            ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.5'],
            '10.0.0.1'
        );

        $this->assertSame('203.0.113.5', $ip);
    }

    public function testSpoofedLeftmostForwardedEntryIsNotTrusted(): void
    {
        // Client sent "X-Forwarded-For: 1.2.3.4"; our proxy appended the real peer.
        $ip = $this->clientIpWith(
            ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4, 203.0.113.5'],
            '10.0.0.1'
        );

        $this->assertSame('203.0.113.5', $ip);
    }

    public function testChainOfTrustedProxiesIsSkipped(): void
    {
        $ip = $this->clientIpWith(
            ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.5, 10.0.0.2'],
            '10.0.0.1,10.0.0.2'
        );

        $this->assertSame('203.0.113.5', $ip);
    }
}
