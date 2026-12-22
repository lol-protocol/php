<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Rutas\RegistroDeUrls;
use PHPUnit\Framework\TestCase;

/** Lo común de las pruebas del registro de URLs: una carpeta de trabajo, un reloj fijo y el registro sobre ellos. */
abstract class PruebaDeRegistroDeUrls extends TestCase
{
    protected const CONOCIDAS = ['robots.txt', 'sitemap.xml', 'sitemap', 'b', 'c', 'p', 'r', '0', 'cart', 'checkout', 'shipping'];

    protected string $dir;
    protected int $ahora = 1_761_900_000; // 2025-10-31

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/registro-urls-' . getmypid() . '-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    protected function registro(): RegistroDeUrls
    {
        return new RegistroDeUrls($this->dir, fn(): int => $this->ahora);
    }
}
