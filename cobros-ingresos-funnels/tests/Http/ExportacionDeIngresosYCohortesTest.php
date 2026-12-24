<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Repositories\Funnel\FunnelRepository;

/** Los CSV de «Ingresos por canal» (Funnel) y de las cohortes de conversion: lo mismo que muestra la pantalla, con el periodo de la URL. */
final class ExportacionDeIngresosYCohortesTest extends HttpTestCase
{
    private const AMPLIO = 'desde=2000-01-01&hasta=2099-12-31';

    public function testLosIngresosPorCanalSeDescarganComoCsvAdjuntoSinCache(): void
    {
        $r = $this->get('page=funnel-csv&' . self::AMPLIO);

        $this->assertStatus(200, $r);
        self::assertMatchesRegularExpression('/^Content-Type: text\/csv; charset=utf-8\r?$/mi', $r['cabeceras']);
        self::assertMatchesRegularExpression('/^Content-Disposition: attachment; filename="ingresos-por-canal-' . date('Y-m-d') . '\.csv"\r?$/mi', $r['cabeceras']);
        self::assertMatchesRegularExpression('/^Cache-Control: no-store\r?$/mi', $r['cabeceras']);
    }

    public function testLosIngresosPorCanalTraenUnaFilaPorCanalMasElTotalIgualAlRepositorio(): void
    {
        $filas = self::leer($this->get('page=funnel-csv&' . self::AMPLIO)['cuerpo']);
        $esperado = (new FunnelRepository())->ingresosPorCanal('2000-01-01', '2099-12-31');

        self::assertSame(
            ['Canal', 'Visitantes', 'Clientes', 'Clientes con enlace', 'Cobrado USD', 'LTV por cliente USD', 'Cobrado por visitante USD'],
            $filas[0]
        );
        self::assertCount(count($esperado['filas']) + 2, $filas, 'encabezado + un canal por fila + el total');

        $total = end($filas);
        self::assertSame('Todos los canales', $total[0]);
        self::assertSame((string) $esperado['total']['visitantes'], (string) $total[1]);
        self::assertSame((string) $esperado['total']['clientes'], (string) $total[2]);
        self::assertEqualsWithDelta($esperado['total']['cobrado_usd'], (float) $total[4], 0.005);

        // Cada celda de cada canal es la del repositorio (null sale vacio): ninguna columna cambiada de lugar.
        foreach ($esperado['filas'] as $i => $e) {
            $f = $filas[$i + 1];
            self::assertSame($e['etiqueta'] === null ? '' : \App\Vista\Etiquetas::canal($e['etiqueta']), $f[0]);
            self::assertSame([(string) $e['visitantes'], (string) $e['clientes'], (string) $e['con_cliente']], [$f[1], $f[2], $f[3]]);
            self::assertEqualsWithDelta($e['cobrado_usd'], (float) $f[4], 0.005, 'cobrado');
            self::assertEqualsWithDelta($e['ltv_usd'] ?? 0.0, $e['ltv_usd'] === null ? 0.0 : (float) $f[5], 0.005, 'LTV por cliente');
            self::assertEqualsWithDelta($e['por_visitante_usd'] ?? 0.0, $e['por_visitante_usd'] === null ? 0.0 : (float) $f[6], 0.005, 'por visitante');
            self::assertSame($e['ltv_usd'] === null, $f[5] === '', 'el LTV vacio es el que no se puede calcular');
        }

        // Los visitantes de los canales suman los del total, y lo cobrado, lo cobrado.
        $canales = array_slice($filas, 1, -1);
        self::assertSame((int) $total[1], array_sum(array_map(static fn (array $f): int => (int) $f[1], $canales)));
        self::assertEqualsWithDelta((float) $total[4], array_sum(array_map(static fn (array $f): float => (float) $f[4], $canales)), 0.05);
        foreach ($canales as $f) {
            self::assertMatchesRegularExpression('/^-?\d+\.\d{2}$/', (string) $f[4], 'lo cobrado es un numero con los dos decimales del dolar');
        }
    }

    public function testElPeriodoDeLaUrlAcotaLosIngresosPorCanal(): void
    {
        $vacio = self::leer($this->get('page=funnel-csv&desde=1990-01-01&hasta=1990-01-31')['cuerpo']);

        self::assertCount(1, $vacio, 'un periodo sin visitas: solo el encabezado, ni siquiera el total');
    }

    public function testLaPantallaDelFunnelYLaDeCohortesOfrecenSuCsvConElPeriodo(): void
    {
        self::assertMatchesRegularExpression(
            '~<a href="\?page=funnel-csv&amp;[^"]*desde=2000-01-01[^"]*">Exportar CSV</a>~',
            $this->get('page=funnel&' . self::AMPLIO)['cuerpo']
        );
        self::assertMatchesRegularExpression(
            '~<a href="\?page=cohortes-csv&amp;[^"]*desde=2000-01-01[^"]*">Exportar CSV</a>~',
            $this->get('page=cohortes&' . self::AMPLIO)['cuerpo']
        );
    }

    public function testLasCohortesSeDescarganComoConteosConElMesEnIso(): void
    {
        $r = $this->get('page=cohortes-csv&' . self::AMPLIO);
        $this->assertStatus(200, $r);
        self::assertMatchesRegularExpression('/^Content-Disposition: attachment; filename="cohortes-de-conversion-' . date('Y-m-d') . '\.csv"\r?$/mi', $r['cabeceras']);

        $filas = self::leer($r['cuerpo']);
        $esperado = (new FunnelRepository())->cohortes('2000-01-01', '2099-12-31');

        self::assertSame(['Cohorte', 'Visitantes', 'Mismo mes', 'En 1 mes', 'En 2 meses', 'En 3 meses', 'Meses cerrados'], $filas[0]);
        self::assertCount(count($esperado) + 1, $filas);
        self::assertNotEmpty($esperado);
        foreach (array_slice($filas, 1) as $i => $f) {
            self::assertMatchesRegularExpression('/^\d{4}-\d{2}$/', (string) $f[0], 'el mes en ISO');
            self::assertSame($esperado[$i]['cohorte'], $f[0]);
            self::assertSame(
                [(string) $esperado[$i]['total'], (string) $esperado[$i]['m0'], (string) $esperado[$i]['m1'], (string) $esperado[$i]['m2'], (string) $esperado[$i]['m3'], (string) $esperado[$i]['meses_cerrados']],
                [(string) $f[1], (string) $f[2], (string) $f[3], (string) $f[4], (string) $f[5], (string) $f[6]]
            );
            self::assertLessThanOrEqual((int) $f[1], (int) $f[5], 'una cohorte no convierte a mas gente de la que visito');
            self::assertTrue((int) $f[2] <= (int) $f[3] && (int) $f[3] <= (int) $f[4] && (int) $f[4] <= (int) $f[5], 'la conversion acumulada no baja');
        }
    }

    public function testElPeriodoDeLaUrlAcotaLasCohortes(): void
    {
        self::assertCount(1, self::leer($this->get('page=cohortes-csv&desde=1990-01-01&hasta=1990-01-31')['cuerpo']), 'solo el encabezado');
    }
}
