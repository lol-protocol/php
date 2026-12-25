<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dominio\ValidacionDeFechas;
use PHPUnit\Framework\TestCase;

final class ValidacionDeFechasTest extends TestCase
{
    public function testFechaEsValidaAceptaFechasReales(): void
    {
        self::assertTrue(ValidacionDeFechas::fechaEsValida('2026-01-15'));
        self::assertTrue(ValidacionDeFechas::fechaEsValida('2024-02-29'), '2024 es bisiesto');
    }

    public function testFechaNoEsFuturaAceptaHoyYElPasadoPeroNoManana(): void
    {
        self::assertTrue(ValidacionDeFechas::fechaNoEsFutura('2026-01-15', '2026-06-15'));
        self::assertTrue(ValidacionDeFechas::fechaNoEsFutura('2026-06-15', '2026-06-15'), 'hoy vale');
        self::assertFalse(ValidacionDeFechas::fechaNoEsFutura('2026-06-16', '2026-06-15'), 'mañana no');
        self::assertFalse(ValidacionDeFechas::fechaNoEsFutura('2999-01-01'), 'sin $hoy se usa el dia real');
    }

    public function testFechaEsValidaRechazaTextoSuelto(): void
    {
        self::assertFalse(ValidacionDeFechas::fechaEsValida('esto-no-es-una-fecha'));
        self::assertFalse(ValidacionDeFechas::fechaEsValida(''));
    }

    public function testFechaEsValidaRechazaFechasImposiblesAunqueTenganElFormatoCorrecto(): void
    {
        self::assertFalse(ValidacionDeFechas::fechaEsValida('2026-13-40'), 'mes 13 no existe');
        self::assertFalse(ValidacionDeFechas::fechaEsValida('2025-02-29'), '2025 no es bisiesto');
    }

    public function testElAnioCeroNoEsUnaFecha(): void
    {
        $this->assertFalse(ValidacionDeFechas::fechaEsValida('0000-01-01'));
        $this->assertFalse(ValidacionDeFechas::fechaEsValida('0000-12-31'));
        $this->assertTrue(ValidacionDeFechas::fechaEsValida('0001-01-01'));
    }
}
