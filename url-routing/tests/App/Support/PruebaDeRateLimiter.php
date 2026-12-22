<?php

declare(strict_types=1);

namespace Tests\App\Support;

use PHPUnit\Framework\TestCase;

/** Lo común de las pruebas del limitador de pedidos: una IP distinta por prueba y los archivos que hay que borrar al terminar. */
abstract class PruebaDeRateLimiter extends TestCase
{
    /** @var string[] */
    protected array $filesToClean = [];

    protected function tearDown(): void
    {
        foreach ($this->filesToClean as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }
        $this->filesToClean = [];
    }

    protected function uniqueIp(): string
    {
        $ip = '10.0.0.' . random_int(1, 254) . '-' . uniqid();
        $this->filesToClean[] = sys_get_temp_dir() . '/rate_limit_' . hash('sha256', $ip);
        return $ip;
    }
}
