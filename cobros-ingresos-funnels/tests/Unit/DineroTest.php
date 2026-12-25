<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dominio\Dinero;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class DineroTest extends TestCase
{
    public function testPasaUnMontoAMilesimasEnteras(): void
    {
        self::assertSame(602850, Dinero::milesimas(602.85));
        self::assertSame(1505, Dinero::milesimas(1.505));
        self::assertSame(1005, Dinero::milesimas('1.005'), 'el texto que devuelve la base');
        self::assertSame(570, Dinero::milesimas(0.57), '0.57 * 1000 da 569.9999999999999: redondea, no trunca');
        self::assertSame(500, Dinero::milesimas(1.505 - 1.005), 'la resta de floats no deja ruido');
        self::assertSame(-1, Dinero::milesimas(-0.001));
    }

    public function testMilesimasRechazaLoQueNoEsFinito(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Dinero::milesimas(INF);
    }

    public function testPasaUnMontoACentavosEnteros(): void
    {
        self::assertSame(60285, Dinero::centavos(602.85));
        self::assertSame(1, Dinero::centavos(0.01));
        self::assertSame(0, Dinero::centavos(0.0));
        self::assertSame(-1, Dinero::centavos(-0.01), 'un saldo negativo (sobrecobro) conserva su signo');
        self::assertSame(1200, Dinero::centavos(12));
    }

    public function testElTopeDeLaColumnaCabeSinPerderPrecision(): void
    {
        // NUMERIC(15, 3): ValidacionDeMontos::MONTO_MAXIMO es el mayor monto que acepta la base (aqui, el de dos decimales).
        self::assertSame(99_999_999_999_999, Dinero::centavos(999_999_999_999.99));
    }

    public function testDeTextoLeeElPuntoDecimal(): void
    {
        self::assertSame(1500.5, Dinero::deTexto('1500.50'));
        self::assertSame(100.0, Dinero::deTexto('100'));
        self::assertSame(602.85, Dinero::deTexto(' 602.85 '), 'los espacios de los bordes no cuentan');
        self::assertSame(0.0, Dinero::deTexto('0'));
        self::assertSame(1500.5, Dinero::deTexto('1500.5'), 'un decimal');
        self::assertSame(0.01, Dinero::deTexto('0.01'), 'un centavo');
        self::assertSame(999_999_999_999.99, Dinero::deTexto('999999999999.99'), 'el tope de la columna');
    }

    /** Con cuatro decimales o mas no hay forma de grupo de miles: se lee tal cual (Peticion::monto() redondea). */
    public function testDeTextoLeeCuatroDecimalesOMasSinAdivinar(): void
    {
        self::assertSame(10.0051, Dinero::deTexto('10.0051'));
        self::assertSame(1.5, Dinero::deTexto('1.5000'));
        self::assertSame(1.0E-7, Dinero::deTexto('0.0000001'), 'es un monto bien escrito; Validacion lo rechaza por ser menor a un centavo');
    }

    /**
     * (float) "1.500,50" da 1.5: PHP lee hasta la primera coma y calla. Un script que mande el formato
     * latino creaba una boleta 1.000 veces menor sin ningun aviso, porque 1.5 es un monto valido.
     *
     * @return array<string, array{string}>
     */
    public static function textosQueNoSonUnMonto(): array
    {
        return [
            'coma decimal' => ['1500,50'],
            'miles con punto y coma decimal' => ['1.500,50'],
            'miles con coma' => ['1,500.50'],
            'miles con espacio' => ['1 500.50'],
            'exponente' => ['1e3'],
            'signo' => ['-5'],
            'mas' => ['+5'],
            'sin parte entera' => ['.5'],
            'punto suelto' => ['5.'],
            'tres decimales' => ['10.005'],
            'tres decimales que parecen miles' => ['1.500'],
            'tres decimales en cero' => ['1.000'],
            'tres decimales con parte entera larga' => ['1500.505'],
            'texto' => ['abc'],
            'vacio' => [''],
            'infinito' => ['INF'],
            'hexadecimal' => ['0x10'],
        ];
    }

    #[DataProvider('textosQueNoSonUnMonto')]
    public function testDeTextoRechazaLoQueNoEsUnMonto(string $texto): void
    {
        $this->expectException(InvalidArgumentException::class);
        Dinero::deTexto($texto);
    }

    public function testAceptaElTextoQueDevuelveLaBase(): void
    {
        self::assertSame(60285, Dinero::centavos('602.85'));
        self::assertSame(10000, Dinero::centavos('100.00'));
        self::assertSame(5, Dinero::centavos('0.05'));
    }

    /** 0.57 * 100 da 56.99999999999999: truncar a entero perderia un centavo. */
    public function testRedondeaAlCentavoEnVezDeTruncar(): void
    {
        self::assertSame(57, Dinero::centavos(0.57));
        self::assertSame(113, Dinero::centavos(1.13));
    }

    public function testAbsorbeElRuidoDeUnaSumaDeFloats(): void
    {
        self::assertNotSame(0.3, 0.1 + 0.2, 'el float arrastra ruido...');
        self::assertSame(30, Dinero::centavos(0.1 + 0.2), '...y los centavos no');

        // En float, 807751.45 + 562824.39 da 1370575.8399999999 y no 1370575.84.
        self::assertLessThan(1370575.84, 807751.45 + 562824.39);
        self::assertSame(137_057_584, Dinero::centavos(807751.45 + 562824.39));
    }

    /** Sumar en centavos da el mismo resultado que la suma decimal exacta, con montos de la base de sobra. */
    public function testSumarEnCentavosEsExactoParaMuchosPares(): void
    {
        $azar = new Randomizer(new Mt19937(2026)); // semilla propia: no toca el mt_rand global
        for ($i = 0; $i < 20_000; $i++) {
            $a = $azar->getInt(1, 99_999_999) / 100;
            $b = $azar->getInt(1, 99_999_999) / 100;

            self::assertSame(
                Dinero::centavos($a) + Dinero::centavos($b),
                Dinero::centavos(round($a + $b, 2)),
                "{$a} + {$b}"
            );
        }
    }

    public function testUnCentavoOMenosCuentaComoCero(): void
    {
        self::assertSame(1, Dinero::centavos(Dinero::UN_CENTAVO), 'la constante es de verdad un centavo');

        foreach ([0.0, 0.004, Dinero::UN_CENTAVO, -3.5] as $monto) {
            self::assertTrue(Dinero::cuentaComoCero($monto), "{$monto} cuenta como cero");
        }
        foreach ([0.02, 1.0, 602.85] as $monto) {
            self::assertFalse(Dinero::cuentaComoCero($monto), "{$monto} no cuenta como cero");
        }
    }

    /** 0.1 + 0.2 - 0.29 da 0.010000000000000009: en float "pasa" de 0.01, en centavos es exactamente un centavo. */
    public function testElRuidoDeUnaCuentaNoSacaAUnCentavoDeLaRegla(): void
    {
        self::assertGreaterThan(Dinero::UN_CENTAVO, 0.1 + 0.2 - 0.29, 'el float arrastra ruido...');
        self::assertTrue(Dinero::cuentaComoCero(0.1 + 0.2 - 0.29), '...y la regla no');
    }

    public function testUnMontoInfinitoEsUnError(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Dinero::centavos(INF);
    }

    public function testUnMontoNanEsUnError(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Dinero::centavos(NAN);
    }

    /** Un float convertido tal cual lleva 14 cifras: el maximo se volvia "1.0E+12". */
    public function testElMontoParaLaBaseConservaSusTresDecimales(): void
    {
        $this->assertSame('999999999999.999', Dinero::paraLaBase(999999999999.999));
        $this->assertSame('123456789012.345', Dinero::paraLaBase(123456789012.345));
        $this->assertSame('0.001', Dinero::paraLaBase(0.001));
    }
}
