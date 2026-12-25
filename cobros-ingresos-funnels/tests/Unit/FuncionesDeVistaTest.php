<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class FuncionesDeVistaTest extends TestCase
{
    public function testMesLabelConvierteFormatoIsoAEspanolCorto(): void
    {
        self::assertSame('mar 2026', etiqueta_de_mes('2026-03'));
        self::assertSame('dic 2025', etiqueta_de_mes('2025-12'));
    }

    public function testLaTasaSeMuestraSinLosCerosQueSobran(): void
    {
        self::assertSame('0.001', tasa_en_usd('0.00100000'));
        self::assertSame('1.09', tasa_en_usd('1.09000000'));
        self::assertSame('100', tasa_en_usd('100.00000000'));
        self::assertSame('0.00000001', tasa_en_usd('0.00000001'));
        self::assertSame('100', tasa_en_usd('100'), 'sin punto decimal no se recorta nada: «100» no pasa a «1»');
        self::assertSame('10', tasa_en_usd('10'));
    }

    public function testLasUnidadesPorDolarTienenDosDecimalesDesdeCienYCuatroPorDebajo(): void
    {
        self::assertSame('1,000.00', unidades_por_usd('0.00100000'), 'CLP: mil pesos por dolar');
        self::assertSame('100.00', unidades_por_usd('0.01'), 'justo cien: dos decimales');
        self::assertSame('0.9091', unidades_por_usd('1.10000000'), 'EUR: con dos decimales, un cambio chico no se veria');
        self::assertSame('1.0000', unidades_por_usd('1'));
        self::assertSame('', unidades_por_usd('0'));
        self::assertSame('', unidades_por_usd('-1'));
    }

    public function testPctAlturaEscalaContraElMaximo(): void
    {
        self::assertSame(50.0, altura_en_pct(50.0, 100.0));
        self::assertSame(100.0, altura_en_pct(100.0, 100.0));
    }

    public function testPctAlturaDaCeroCuandoNoHayValorOMaximo(): void
    {
        self::assertSame(0.0, altura_en_pct(0.0, 100.0));
        self::assertSame(0.0, altura_en_pct(50.0, 0.0));
    }

    public function testPctAlturaTienePisoVisibleParaValoresChicos(): void
    {
        // Un valor > 0 nunca debe desaparecer del grafico por redondear a 0%.
        $resultado = altura_en_pct(1.0, 100_000.0);
        self::assertGreaterThanOrEqual(2.0, $resultado);
    }

    public function testMoneyCompactaUsaSufijosParaMilesYMillones(): void
    {
        self::assertSame('$12.3K', dinero_compacto(12345.0));
        self::assertSame('$4.2M', dinero_compacto(4_200_000.0));
        self::assertSame('$999.00', dinero_compacto(999.0));
    }

    /** dinero_compacto() se comia el signo en los tramos K/M: -4.2M se veia igual que +4.2M. */
    public function testMoneyCompactaConservaElSignoDeLosNegativos(): void
    {
        self::assertSame('-$12.3K', dinero_compacto(-12345.0));
        self::assertSame('-$4.2M', dinero_compacto(-4_200_000.0));
        self::assertSame('-$999.00', dinero_compacto(-999.0));
    }

    /** El signo va antes del simbolo: los cobros netos pueden dar negativo si hay devoluciones. */
    public function testMoneyPoneElSignoAntesDelSimbolo(): void
    {
        self::assertSame('-$58.00', \App\Nucleo\Config::dinero(-58.0));
        self::assertSame('$58.00', \App\Nucleo\Config::dinero(58.0));
    }

    public function testDeltaPctNuloSinBaseDeComparacion(): void
    {
        self::assertNull(variacion_pct(100.0, 0.0));
    }

    public function testDeltaPctCalculaVariacionRelativa(): void
    {
        self::assertEqualsWithDelta(10.0, variacion_pct(110.0, 100.0), 0.001);
        self::assertEqualsWithDelta(-25.0, variacion_pct(75.0, 100.0), 0.001);
    }

    public function testDeltaBadgeColoreaSegunSiSubirEsBueno(): void
    {
        self::assertStringContainsString('good', insignia_de_variacion(10.0, subirEsBueno: true));
        self::assertStringContainsString('critical', insignia_de_variacion(10.0, subirEsBueno: false));
        self::assertStringContainsString('critical', insignia_de_variacion(-10.0, subirEsBueno: true));
    }

    public function testColorCeldaCohorteEsMonotonoConLaIntensidad(): void
    {
        [$fondoBajo] = color_celda_cohorte(10.0);
        [$fondoAlto] = color_celda_cohorte(90.0);

        self::assertNotSame($fondoBajo, $fondoAlto);
        self::assertSame(['var(--gridline)', 'var(--text-muted)'], color_celda_cohorte(0.0));
    }

    public function testDeltaBadgeUsaLaEtiquetaProvista(): void
    {
        self::assertStringContainsString('vs. año anterior', insignia_de_variacion(5.0, true, 'vs. año anterior'));
        self::assertStringContainsString('Sin datos para comparar (vs. año anterior)', insignia_de_variacion(null, true, 'vs. año anterior'));
    }

    public function testDeltaBadgeUsaEtiquetaPorDefectoSiNoSeIndicaOtra(): void
    {
        self::assertStringContainsString('vs. período anterior', insignia_de_variacion(5.0));
    }

    public function testUrlConParametroPreservaLosDemasParametrosDeLaQuery(): void
    {
        $_GET = ['page' => 'cobros', 'meses' => '6'];

        $url = url_con_parametro('pagina', 2);

        self::assertStringStartsWith('?', $url);
        parse_str(ltrim($url, '?'), $params);
        self::assertSame(['page' => 'cobros', 'meses' => '6', 'pagina' => '2'], $params);
    }

    public function testUrlConParametroSobreescribeUnParametroExistente(): void
    {
        $_GET = ['page' => 'cobros', 'pagina' => '3'];

        $url = url_con_parametro('pagina', 5);

        parse_str(ltrim($url, '?'), $params);
        self::assertSame('5', $params['pagina']);
    }

    public function testUrlConParametrosCambiaVariosYSacaLosQueValenNull(): void
    {
        $_GET = ['page' => 'auditoria', 'antes' => '2026-01-01 10:00:00,5', 'pagina' => '3'];

        $url = url_con_parametros(['despues' => '2026-01-01 11:00:00,9', 'antes' => null, 'pagina' => null]);

        parse_str(ltrim($url, '?'), $params);
        self::assertSame(['page' => 'auditoria', 'despues' => '2026-01-01 11:00:00,9'], $params);
    }

    public function testUrlConParametrosSinCambiosDejaLaQueryIgual(): void
    {
        $_GET = ['page' => 'cobros', 'meses' => '6'];

        parse_str(ltrim(url_con_parametros([]), '?'), $params);

        self::assertSame(['page' => 'cobros', 'meses' => '6'], $params);
    }

    public function testSvgBarraIncluyeClaseEstiloColorYTooltip(): void
    {
        $svg = barra_svg('hbar-fill', 'width:50%', 'var(--series-1)', 'Enero: $100');

        self::assertStringContainsString('class="hbar-fill"', $svg);
        self::assertStringContainsString('style="width:50%"', $svg);
        self::assertStringContainsString('fill="var(--series-1)"', $svg);
        self::assertStringContainsString('aria-label="Enero: $100"', $svg);
        self::assertStringContainsString('<title>Enero: $100</title>', $svg);
    }

    public function testSvgBarraEscapaElTooltip(): void
    {
        $svg = barra_svg('bar', 'height:10%', 'red', 'Cliente "VIP" & socio');

        self::assertStringContainsString('Cliente &quot;VIP&quot; &amp; socio', $svg);
    }

    public function testSvgBarraUsaElRadioIndicado(): void
    {
        $svg = barra_svg('bar', 'width:10%', 'blue', 'x', 3);

        self::assertStringContainsString('rx="3"', $svg);
        self::assertStringContainsString('ry="3"', $svg);
    }

    public function testSvgBarraRadioPorDefectoEsCuatro(): void
    {
        $svg = barra_svg('bar', 'width:10%', 'blue', 'x');

        self::assertStringContainsString('rx="4"', $svg);
        self::assertStringContainsString('ry="4"', $svg);
    }

    public function testDeltaBadgeUsaLaUnidadIndicada(): void
    {
        self::assertStringContainsString('+10.0 pp vs. período anterior', insignia_de_variacion(10.0, etiqueta: 'vs. período anterior', unidad: ' pp'));
    }

    public function testDeltaBadgeUsaPorcentajePorDefecto(): void
    {
        self::assertStringContainsString('+10.0%', insignia_de_variacion(10.0));
    }

    public function testCampoMontoLlevaLosLimitesDelServidor(): void
    {
        self::assertSame(
            '<input type="number" name="monto" id="monto" required min="0.001" max="999999999999.999" step="0.001" value="">',
            campo_monto()
        );
        self::assertSame(\App\Dominio\ValidacionDeMontos::MONTO_MAXIMO, 999_999_999_999.999, 'el max del HTML sale de esta constante, cortada a los decimales de la moneda');
    }

    public function testCampoMontoMuestraElValorYLoEscapa(): void
    {
        self::assertStringContainsString('value="602.85"', campo_monto('602.85'));
        self::assertStringContainsString('value="602.85"', campo_monto(602.85));
        self::assertStringContainsString('value="1000"', campo_monto(1000));
        self::assertStringContainsString('value=""', campo_monto(null));
        self::assertStringContainsString('value="&quot;&gt;&lt;script&gt;"', campo_monto('"><script>'));
    }

    public function testTarjetaKpiEscribiraLaEtiquetaYElValorEscapados(): void
    {
        self::assertSame(
            '<div class="panel stat-tile"><span class="label">Cobrado (período)</span><span class="value">$1,500.00</span></div>',
            tarjeta_kpi('Cobrado (período)', '$1,500.00')
        );
        self::assertSame(
            '<div class="panel stat-tile"><span class="label">A &lt;b&gt;&amp; &quot;c&quot;</span><span class="value">&lt;script&gt;</span></div>',
            tarjeta_kpi('A <b>& "c"', '<script>'),
            'etiqueta y valor pasan por e(): un texto con HTML no sale como HTML'
        );
    }

    public function testTarjetaKpiConDetalleLoEscapaYLoColorea(): void
    {
        self::assertStringEndsWith('<span class="delta">a &lt;b&gt;</span></div>', tarjeta_kpi('Saldo', 1, 'a <b>'));
        self::assertStringEndsWith('<span class="delta critical">vencido</span></div>', tarjeta_kpi('Saldo', 1, 'vencido', alerta: true));
        self::assertStringEndsWith('<span class="delta good">al día</span></div>', tarjeta_kpi('Saldo', 1, 'al día', alerta: false));
    }

    public function testFilaVaciaSoloSaleSinResultadosYEscapaElTexto(): void
    {
        self::assertSame("<tr><td colspan=\"3\">Sin &lt;b&gt;datos</td></tr>\n", fila_vacia([], 3, 'Sin <b>datos'));
        self::assertSame('', fila_vacia([['id' => 1]], 3, 'Sin datos'));
    }

    public function testEnlaceAClienteLlevaASuFichaYEscapaElNombre(): void
    {
        self::assertSame('<a href="?page=cliente&id=7">Ana &lt;b&gt;</a>', enlace_a_cliente('7', 'Ana <b>'));
    }

    public function testTarjetaKpiAceptaNumeros(): void
    {
        self::assertStringContainsString('<span class="value">42</span>', tarjeta_kpi('Clientes', 42));
        self::assertStringContainsString('<span class="value">1.5</span>', tarjeta_kpi('Promedio', 1.5));
    }

    public function testPorcentajeLlevaSusDecimalesYElSigno(): void
    {
        self::assertSame('62.5%', porcentaje(62.5));
        self::assertSame('63%', porcentaje(62.5, 0));
        self::assertSame('25.0%', porcentaje_de(1, 4));
        self::assertSame('0%', porcentaje_de(3, 0), 'sin total no hay division entre cero');
    }

    public function testElCambioDeUnaTasaLlevaSignoYSinAnteriorEsUnaRaya(): void
    {
        self::assertSame('+10.00%', cambio_de_tasa('1.10', '1.00'));
        self::assertSame('-50.00%', cambio_de_tasa('0.5', '1'));
        self::assertSame('+0.00%', cambio_de_tasa('1', '1'));
        self::assertSame('—', cambio_de_tasa('1', null));
    }

    public function testLaCotizacionSeVeHastaElMinutoODeEjemplo(): void
    {
        self::assertSame('2026-12-23 10:15', cotizacion_de_tasa('2026-12-23 10:15:59.123456'));
        self::assertStringContainsString('de ejemplo', cotizacion_de_tasa(null));
    }

    public function testLasOpcionesMarcanLaElegidaYEscapan(): void
    {
        $html = opciones([3 => 'Tres <meses>', 'a"b' => 'B'], '3');

        self::assertSame("<option value=\"3\" selected>Tres &lt;meses&gt;</option>\n<option value=\"a&quot;b\" >B</option>\n", $html);
        self::assertStringNotContainsString('selected', opciones(['x' => 'X']));
    }

    public function testLasOpcionesDeClientesLlevanNombreYEmail(): void
    {
        self::assertSame([7 => 'Ana (ana@x.com)'], opciones_de_clientes([['id' => '7', 'nombre' => 'Ana', 'email' => 'ana@x.com']]));
    }

    /** Lo que sobra de restar decimales no es una deuda: se veia "-$0.00". */
    public function testUnRestoDeLaComaFlotanteNoSeMuestraNegativo(): void
    {
        self::assertSame('$0.00', \App\Nucleo\Config::dinero(-0.00000001));
        self::assertSame('-$0.01', \App\Nucleo\Config::dinero(-0.01));
        self::assertStringStartsNotWith('-', dinero_en_moneda(-0.00000001, 'USD'));
        self::assertStringStartsWith('-', dinero_en_moneda(-0.01, 'USD'));
    }

    public function testCompactoNoDiceMilMiles(): void
    {
        self::assertSame('$999.9K', dinero_compacto(999_949.0));
        self::assertSame('$1.0M', dinero_compacto(999_950.0));
    }

    public function testElEnlaceDeCorreoNoDejaQueElEmailAgregueDestinatarios(): void
    {
        self::assertSame('<a href="mailto:ana@ejemplo.com">ana@ejemplo.com</a>', enlace_de_correo('ana@ejemplo.com'));
        self::assertSame('<a href="mailto:a%3Fbcc%3Dotro@ejemplo.com">a?bcc=otro@ejemplo.com</a>', enlace_de_correo('a?bcc=otro@ejemplo.com'));
        self::assertStringContainsString('mailto:a%26cc%3Db%2520@ejemplo.com"', enlace_de_correo('a&cc=b%20@ejemplo.com'));
    }
}
