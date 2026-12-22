<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\RateLimiter;

/** RateLimiter: deja pasar bajo el límite, bloquea sobre él, la ventana se reinicia y cada IP cuenta aparte. */
final class RateLimiterTest extends PruebaDeRateLimiter
{

    public function testAllowsRequestsUnderLimit(): void
    {
        $limiter = RateLimiter::getInstance();
        $ip = $this->uniqueIp();

        for ($i = 0; $i < 5; $i++) {
            $this->assertTrue($limiter->isAllowed($ip, 5, 60));
        }
    }

    public function testALimitOfZeroLetsNobodyInInsteadOfFailing(): void
    {
        $limiter = RateLimiter::getInstance();
        $ip = $this->uniqueIp();

        // RETIRO_MAX_POR_HORA=0 reached min([]), a ValueError: the form answered 500 instead of 429.
        foreach ([0, -1] as $maximo) {
            $this->assertFalse($limiter->isAllowed($ip, $maximo, 3600));
            $this->assertSame(3600, $limiter->retryAfter());
        }
    }

    public function testBlocksRequestsOverLimit(): void
    {
        $limiter = RateLimiter::getInstance();
        $ip = $this->uniqueIp();

        for ($i = 0; $i < 3; $i++) {
            $this->assertTrue($limiter->isAllowed($ip, 3, 60));
        }

        $this->assertFalse($limiter->isAllowed($ip, 3, 60));
    }

    public function testWindowResetsAfterExpiry(): void
    {
        $limiter = RateLimiter::getInstance();
        $ip = $this->uniqueIp();

        $this->assertTrue($limiter->isAllowed($ip, 1, 60));
        $this->assertFalse($limiter->isAllowed($ip, 1, 60));

        // A window that has already elapsed (0 seconds) behaves as expired,
        // so the next request should be allowed again.
        $this->assertTrue($limiter->isAllowed($ip, 1, 0));
    }

    public function testDifferentIpsAreTrackedIndependently(): void
    {
        $limiter = RateLimiter::getInstance();
        $ipA = $this->uniqueIp();
        $ipB = $this->uniqueIp();

        $this->assertTrue($limiter->isAllowed($ipA, 1, 60));
        $this->assertFalse($limiter->isAllowed($ipA, 1, 60));
        $this->assertTrue($limiter->isAllowed($ipB, 1, 60));
    }
}
