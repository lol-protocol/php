<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Rutas\RegistroDeUrls;
use PHPUnit\Framework\TestCase;
use Tests\Support\ConCarpetaTemporal;

/** Lo común de las pruebas del registro de URLs: una carpeta de trabajo, un reloj fijo y el registro sobre ellos. */
abstract class PruebaDeRegistroDeUrls extends TestCase
{
    use ConCarpetaTemporal;

    protected const CONOCIDAS = ['robots.txt', 'sitemap.xml', 'sitemap', 'b', 'c', 'p', 'r', '0', 'cart', 'checkout', 'shipping'];

    protected int $ahora = 1_761_900_000; // 2025-10-31

    protected function setUp(): void
    {
        $this->elegirCarpeta('registro-urls');
    }

    protected function registro(): RegistroDeUrls
    {
        return new RegistroDeUrls($this->dir, fn(): int => $this->ahora);
    }
}
