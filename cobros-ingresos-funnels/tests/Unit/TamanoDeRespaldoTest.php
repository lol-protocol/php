<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Respaldo\TamanoDeRespaldo;
use PHPUnit\Framework\TestCase;

final class TamanoDeRespaldoTest extends TestCase
{
    public function testLegibleEligeLaUnidadEnLosLimites(): void
    {
        self::assertSame('0 bytes', TamanoDeRespaldo::legible(0));
        self::assertSame('1023 bytes', TamanoDeRespaldo::legible(1023));
        self::assertSame('1.0 KB', TamanoDeRespaldo::legible(1024));
        self::assertSame('1024.0 KB', TamanoDeRespaldo::legible(1_048_575));
        self::assertSame('1.0 MB', TamanoDeRespaldo::legible(1_048_576));
        self::assertSame('1.5 MB', TamanoDeRespaldo::legible(1_572_864));
    }

    public function testSinAnteriorNoHayAdvertencia(): void
    {
        self::assertNull(TamanoDeRespaldo::advertencia(0, null));
    }

    public function testJustoLaMitadDelAnteriorNoAvisaYUnByteMenosSi(): void
    {
        $anterior = ['nombre' => 'base-20261201-000000.dump', 'bytes' => 2000];

        self::assertNull(TamanoDeRespaldo::advertencia(1000, $anterior));
        self::assertNull(TamanoDeRespaldo::advertencia(5000, $anterior));

        $aviso = TamanoDeRespaldo::advertencia(999, $anterior);
        self::assertNotNull($aviso);
        self::assertStringContainsString('999 bytes', $aviso);
        self::assertStringContainsString('base-20261201-000000.dump', $aviso);
        self::assertStringContainsString('2.0 KB', $aviso);
        self::assertStringContainsString('menos de la mitad', $aviso);
    }
}
