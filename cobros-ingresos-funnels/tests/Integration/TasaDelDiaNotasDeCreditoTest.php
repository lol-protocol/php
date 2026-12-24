<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Reportes\IngresosYCobrosRepository;
use App\Repositories\Notas\NotaCreditoRepository;

/**
 * La tasa de las notas de crédito; ver TasaDelDiaTest.
 */
final class TasaDelDiaNotasDeCreditoTest extends TasaDelDiaTestCase
{
    /**
     * Un pago cobrado a 0.80 y devuelto cuando la tasa ya esta en 1.00 tiene que
     * restar lo mismo que sumo. Con la tasa de hoy en la nota, devolver 400 daria
     * 400 en lugar de 320 y el "cobrado" del mes quedaria negativo en 80 dolares que
     * nadie cobro.
     */
    public function testLaNotaDeCreditoTomaElPromedioDeLosPagosQueDevuelve(): void
    {
        $repo = new IngresosYCobrosRepository();
        $this->fijarTasa('0.80000000');
        $boleta = $this->boleta('1000.00');
        $this->pago($boleta, '100.00');
        $this->fijarTasa('1.00000000');
        $this->pago($boleta, '300.00');

        $this->fijarTasa('1.50000000');   // cuando se anula, la tasa de hoy es otra
        $nota = (new NotaCreditoRepository())->crear([
            'boleta_id' => $boleta, 'cliente_id' => $this->clienteId, 'monto' => '400.00',
            'moneda_codigo' => $this->moneda, 'fecha' => '2090-03-25', 'motivo' => 'Boleta anulada',
        ]);

        // (100 * 0.80 + 300 * 1.00) / 400 = 0.95
        self::assertSame('0.950000000000', $this->tasaGrabada('notas_credito', $nota));
        $kpis = $repo->kpis('2090-03-01', '2090-03-31');
        self::assertEqualsWithDelta(380.0, $kpis['cobrado_bruto'], 0.001, '100 * 0.80 + 300 * 1.00');
        self::assertEqualsWithDelta(380.0, $kpis['devoluciones'], 0.001, '400 * 0.95');
        self::assertEqualsWithDelta(0.0, $kpis['cobrado'], 0.001, 'el cobro y la devolucion se cancelan');
        self::assertEqualsWithDelta(0.0, $repo->cobrosPorMes('2090-03-01', '2090-03-31')[0]['total'], 0.001);
    }

    public function testLaNotaDeCreditoNoCuentaLosPagosAnulados(): void
    {
        $this->fijarTasa('1.00000000');
        $boleta = $this->boleta('1000.00');
        $this->pago($boleta, '100.00');
        $anulado = $this->pago($boleta, '300.00');
        Database::connection()->prepare('UPDATE pagos SET anulada = TRUE, tasa_a_usd = 9 WHERE id = :id')->execute([':id' => $anulado]);

        $nota = (new NotaCreditoRepository())->crear([
            'boleta_id' => $boleta, 'cliente_id' => $this->clienteId, 'monto' => '100.00',
            'moneda_codigo' => $this->moneda, 'fecha' => '2090-03-25', 'motivo' => 'Prueba',
        ]);

        self::assertSame('1.000000000000', $this->tasaGrabada('notas_credito', $nota), 'el pago anulado, con su tasa de 9, no pesa');
    }

    public function testUnaNotaSobreUnaBoletaSinPagosTomaLaTasaDelDia(): void
    {
        $this->fijarTasa('1.75000000');
        $boleta = $this->boleta();

        $nota = (new NotaCreditoRepository())->crear([
            'boleta_id' => $boleta, 'cliente_id' => $this->clienteId, 'monto' => '10.00',
            'moneda_codigo' => $this->moneda, 'fecha' => '2090-03-25', 'motivo' => 'Sin pagos',
        ]);

        self::assertSame('1.750000000000', $this->tasaGrabada('notas_credito', $nota));
    }
}
