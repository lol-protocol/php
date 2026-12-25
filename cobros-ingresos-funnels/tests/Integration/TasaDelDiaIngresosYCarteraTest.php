<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Cartera\CarteraAbierta;
use App\Repositories\Reportes\IngresosYCobrosRepository;
use App\Repositories\Notas\NotaCreditoRepository;
use App\Repositories\Reportes\LtvRepository;
use App\Repositories\Reportes\SegmentacionRepository;

/**
 * Los ingresos, los cobros, la cartera, el LTV y la facturación por cliente frente a la tasa de cada fila; ver TasaDelDiaTest.
 */
final class TasaDelDiaIngresosYCarteraTest extends TasaDelDiaTestCase
{
    public function testLosIngresosYLosCobrosDeUnMesCerradoNoSeMuevenConLaTasa(): void
    {
        $repo = new IngresosYCobrosRepository();
        $this->fijarTasa('1.25000000');
        $boleta = $this->boleta('1000.00');
        $this->pago($boleta, '400.00', metodo: 'tarjeta');

        $kpis = $repo->kpis('2090-03-01', '2090-03-31');
        self::assertEqualsWithDelta(1250.0, $kpis['facturado'], 0.001);
        self::assertEqualsWithDelta(500.0, $kpis['cobrado'], 0.001);
        $ingresos = $repo->ingresosPorMes('2090-03-01', '2090-03-31');
        $cobros = $repo->cobrosPorMes('2090-03-01', '2090-03-31');
        $metodos = $repo->porMetodo('2090-03-01', '2090-03-31');

        $this->fijarTasa('2.00000000');   // la moneda se duplica: el pasado no cambia

        self::assertEquals($kpis, $repo->kpis('2090-03-01', '2090-03-31'));
        self::assertEquals($ingresos, $repo->ingresosPorMes('2090-03-01', '2090-03-31'));
        self::assertEquals($cobros, $repo->cobrosPorMes('2090-03-01', '2090-03-31'));
        self::assertEquals($metodos, $repo->porMetodo('2090-03-01', '2090-03-31'));
        self::assertEqualsWithDelta(1250.0, (float) $ingresos[0]['total'], 0.001);
        self::assertEqualsWithDelta(500.0, $cobros[0]['total'], 0.001);
        self::assertSame('tarjeta', $metodos[0]['metodo']);
        self::assertEqualsWithDelta(500.0, (float) $metodos[0]['total'], 0.001);
    }

    public function testCadaMesSeConvierteConLaTasaDeSuMomento(): void
    {
        $repo = new IngresosYCobrosRepository();
        $this->fijarTasa('1.00000000');
        $this->boleta('1000.00', '2090-05-10', '2090-06-10');
        $this->fijarTasa('3.00000000');
        $this->boleta('1000.00', '2090-06-10', '2090-07-10');

        $porMes = array_column($repo->ingresosPorMes('2090-05-01', '2090-06-30'), 'total', 'mes');

        self::assertEqualsWithDelta(1000.0, (float) $porMes['2090-05'], 0.001);
        self::assertEqualsWithDelta(3000.0, (float) $porMes['2090-06'], 0.001);
    }

    /** La cartera es plata por cobrar: se valua a la tasa de hoy, y es lo unico en USD que se mueve con ella. */
    public function testLaCarteraPendienteSiSeValuaALaTasaDeHoy(): void
    {
        $repo = new IngresosYCobrosRepository();
        $this->fijarTasa('1.25000000');
        $boleta = $this->boleta('1000.00', date('Y-m-d'), date('Y-m-d', strtotime('+30 days')));
        $this->pago($boleta, '400.00', date('Y-m-d'));

        $antes = (new CarteraAbierta())->carteraPorAntiguedad();
        $this->fijarTasa('2.00000000');
        $despues = (new CarteraAbierta())->carteraPorAntiguedad();

        self::assertEqualsWithDelta(
            600.0 * (2.0 - 1.25),
            $despues['Al día'] - $antes['Al día'],
            0.05,
            'los 600 que faltan cobrar valen 0.75 mas por unidad que antes'
        );
        self::assertEqualsWithDelta($antes['1-30 días'], $despues['1-30 días'], 0.001);
    }

    public function testElLtvYLaFacturacionPorClienteUsanLaTasaDeCadaFila(): void
    {
        $repo = new SegmentacionRepository();
        $this->fijarTasa('1.25000000');
        $boleta = $this->boleta('1000.00');
        $this->pago($boleta, '400.00');
        $this->pago(null, '100.00');   // un anticipo, sin boleta

        $ltv = static fn (): array => array_column((new LtvRepository())->ltvPorCohorte(), 'ltv_promedio', 'cohorte');
        $ciudad = static function () use ($repo): array {
            return array_column($repo->topPorDimensiones(1000000)['ciudad'], 'total_facturado', 'etiqueta');
        };

        // El top de ciudades muestra cada una con su pais: «Ciudad de la tasa del dia (Argentina)».
        $pais = Database::connection()->query("SELECT nombre FROM paises WHERE codigo = 'AR'")->fetchColumn();
        $etiquetaDeLaCiudad = "Ciudad de la tasa del dia ({$pais})";

        self::assertEqualsWithDelta(625.0, (float) $ltv()['2091-02'], 0.001, '(400 + 100) * 1.25');
        self::assertEqualsWithDelta(1250.0, (float) $ciudad()[$etiquetaDeLaCiudad], 0.001);

        $this->fijarTasa('4.00000000');

        self::assertEqualsWithDelta(625.0, (float) $ltv()['2091-02'], 0.001, 'el LTV de la cohorte no cambia');
        self::assertEqualsWithDelta(1250.0, (float) $ciudad()[$etiquetaDeLaCiudad], 0.001, 'tampoco lo facturado por el cliente');
    }

    public function testElLtvDescuentaLasNotasDeCreditoConSuPropiaTasa(): void
    {
        $this->fijarTasa('1.25000000');
        $boleta = $this->boleta('1000.00');
        $this->pago($boleta, '400.00');
        $this->fijarTasa('3.00000000');
        (new NotaCreditoRepository())->crear([
            'boleta_id' => $boleta, 'cliente_id' => $this->clienteId, 'monto' => '400.00',
            'moneda_codigo' => $this->moneda, 'fecha' => '2090-03-25', 'motivo' => 'Boleta anulada',
        ]);

        $ltv = array_column((new LtvRepository())->ltvPorCohorte(), 'ltv_promedio', 'cohorte');

        self::assertEqualsWithDelta(0.0, (float) $ltv['2091-02'], 0.001, 'cobrado y devuelto a la misma tasa: el cliente no dejo nada');
    }
}
