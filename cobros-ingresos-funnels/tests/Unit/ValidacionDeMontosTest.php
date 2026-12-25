<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dominio\ValidacionDeMontos;
use PHPUnit\Framework\TestCase;

final class ValidacionDeMontosTest extends TestCase
{
    public function testMontoNormalEstaEnRango(): void
    {
        self::assertTrue(ValidacionDeMontos::montoEnRango(0.01));
        self::assertTrue(ValidacionDeMontos::montoEnRango(1500.50));
        self::assertTrue(ValidacionDeMontos::montoEnRango(ValidacionDeMontos::MONTO_MAXIMO));
    }

    /** NUMERIC(14, 2) lo redondea a 0.00 y viola el CHECK (monto > 0): era un 500. */
    public function testMontoQueRedondeaACeroNoEstaEnRango(): void
    {
        self::assertFalse(ValidacionDeMontos::montoEnRango(0.004));
        self::assertFalse(ValidacionDeMontos::montoEnRango(0.0));
        self::assertFalse(ValidacionDeMontos::montoEnRango(-5.0));
    }

    /** Desborda NUMERIC(14, 2): tambien era un 500. */
    public function testMontoGiganteOInfinitoNoEstaEnRango(): void
    {
        self::assertFalse(ValidacionDeMontos::montoEnRango(1e12));
        self::assertFalse(ValidacionDeMontos::montoEnRango(INF));
        self::assertFalse(ValidacionDeMontos::montoEnRango(NAN));
    }

    /** El yen o el won no tienen fraccion: 100.50 JPY no existe. Las de 2 y 3 decimales no se tocan. */
    public function testUnaMonedaSinDecimalesSoloAdmiteMontosEnteros(): void
    {
        self::assertTrue(ValidacionDeMontos::montoCabeEnLosDecimales(1500.0, 0));
        self::assertTrue(ValidacionDeMontos::montoCabeEnLosDecimales(1.0, 0));
        self::assertFalse(ValidacionDeMontos::montoCabeEnLosDecimales(1500.5, 0));
        self::assertFalse(ValidacionDeMontos::montoCabeEnLosDecimales(0.01, 0));
        self::assertTrue(ValidacionDeMontos::montoCabeEnLosDecimales(1500.5, 2));
        self::assertTrue(ValidacionDeMontos::montoCabeEnLosDecimales(1500.55, 2));
    }

    /** 0.1 + 0.2 + 0.7 da 1.0000000000000002 en flotante: se compara en centavos, no con == sobre el float. */
    public function testElRuidoDeLaComaFlotanteNoHaceFraccionario(): void
    {
        self::assertTrue(ValidacionDeMontos::montoCabeEnLosDecimales(0.1 + 0.2 + 0.7, 0));
        self::assertTrue(ValidacionDeMontos::montoCabeEnLosDecimales(round(602.0 * 1.1 / 1.1, 2), 0));
    }

    public function testElMinimoDeUnMontoEsLaUnidadMenorDeLaMoneda(): void
    {
        self::assertTrue(ValidacionDeMontos::montoEnRango(0.001, 3), 'una milesima de dinar');
        self::assertFalse(ValidacionDeMontos::montoEnRango(0.0004, 3));
        self::assertFalse(ValidacionDeMontos::montoEnRango(0.001, 2), 'en dolares una milesima no existe');
        self::assertFalse(ValidacionDeMontos::montoEnRango(0.001), 'por defecto, dos decimales');
        self::assertTrue(ValidacionDeMontos::montoEnRango(0.01, 0), 'la moneda sin decimales deja el rechazo a montoCabeEnLosDecimales()');
        self::assertTrue(ValidacionDeMontos::montoEnRango(ValidacionDeMontos::MONTO_MAXIMO, 3));
        self::assertFalse(ValidacionDeMontos::montoEnRango(ValidacionDeMontos::MONTO_MAXIMO + 1, 3));
    }

    public function testElTopeEsElDeLaColumnaConTresDecimales(): void
    {
        self::assertSame(999_999_999_999.999, ValidacionDeMontos::MONTO_MAXIMO);
    }
}
