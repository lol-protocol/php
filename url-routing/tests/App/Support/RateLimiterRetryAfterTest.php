<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\RateLimiter;

/** RateLimiter: Retry-After dice cuándo sale el pedido más antiguo de la ventana, y nunca menos de un segundo. */
final class RateLimiterRetryAfterTest extends PruebaDeRateLimiter
{

    public function testRetryAfterTellsWhenTheOldestRequestLeavesTheWindow(): void
    {
        $limiter = RateLimiter::getInstance();
        $ip = $this->uniqueIp();

        $this->assertTrue($limiter->permite($ip, 2, 60));
        $this->assertTrue($limiter->permite($ip, 2, 60));
        $this->assertFalse($limiter->permite($ip, 2, 60));

        // Both requests were made just now, so the wait is the whole window (give or take the second that ticked).
        $this->assertGreaterThanOrEqual(59, $limiter->esperaEnSegundos());
        $this->assertLessThanOrEqual(60, $limiter->esperaEnSegundos());
    }

    public function testRetryAfterShrinksAsTheOldestRequestAges(): void
    {
        $limiter = RateLimiter::getInstance();
        $ip = $this->uniqueIp();
        $file = sys_get_temp_dir() . '/rate_limit_' . hash('sha256', $ip);
        // A client that asked 50 seconds ago (twice) and is over a limit of 2 per minute.
        file_put_contents($file, json_encode([time() - 50, time() - 50]));

        $this->assertFalse($limiter->permite($ip, 2, 60));

        $this->assertGreaterThanOrEqual(9, $limiter->esperaEnSegundos());
        $this->assertLessThanOrEqual(10, $limiter->esperaEnSegundos());
    }

    public function testRetryAfterIsAtLeastOneSecond(): void
    {
        $limiter = RateLimiter::getInstance();
        $ip = $this->uniqueIp();
        $file = sys_get_temp_dir() . '/rate_limit_' . hash('sha256', $ip);
        // The oldest request falls out of the window exactly now: still over the limit by this read, so wait a second.
        file_put_contents($file, json_encode([time() - 59, time() - 59]));

        $this->assertFalse($limiter->permite($ip, 2, 60));

        $this->assertGreaterThanOrEqual(1, $limiter->esperaEnSegundos());
    }
}
