<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas de Cart: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeCart extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    /** @return array<string, array<string, mixed>> */
    protected static function variante(int $stock, bool $activo = true): array
    {
        return ['activo' => $activo, 'stock' => $stock, 'precio_centavos' => 1000, 'moneda' => 'MXN'];
    }
}
