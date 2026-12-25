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
    use ConCarpetaTemporal;

    protected int $ahora = 1_760_000_000;

    protected function setUp(): void
    {
        $this->elegirCarpeta('sitemap-estado');
    }

    protected function estado(): SitemapEstado
    {
        return new SitemapEstado($this->dir, fn(): int => $this->ahora);
    }
}
