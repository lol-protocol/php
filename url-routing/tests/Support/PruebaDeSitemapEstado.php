<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Rutas\SitemapEstado;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas de SitemapEstado: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeSitemapEstado extends TestCase
{
    protected string $dir;
    protected int $ahora = 1_760_000_000;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/sitemap-estado-' . getmypid() . '-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    protected function estado(): SitemapEstado
    {
        return new SitemapEstado($this->dir, fn(): int => $this->ahora);
    }
}
