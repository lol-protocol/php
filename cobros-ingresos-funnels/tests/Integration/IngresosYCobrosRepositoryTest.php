<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Repositories\Pagos\PagoRepository;
use App\Operaciones\AnulacionDeBoleta;
use App\Nucleo\Database;
use App\Dominio\EstadoBoleta;
use App\Repositories\Cartera\CarteraAbierta;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Reportes\IngresosYCobrosRepository;
use App\Repositories\Reportes\DevolucionesEnReportes;
use App\Repositories\Notas\NotaCreditoRepository;

/**
 * Corre contra la base configurada por las env vars DB_*. Requiere haber
 * corrido antes `php bin/recrear_con_datos_de_ejemplo.php` (mismas variables) para tener datos.
 */
final class IngresosYCobrosRepositoryTest extends IntegracionTestCase
{
    public function testCarteraPorAntiguedadSoloSumaSaldosPositivosYCoincideConLaSumaIndependiente(): void
    {
        $buckets = (new CarteraAbierta())->carteraPorAntiguedad();

        self::assertSame(['Al día', '1-30 días', '31-60 días', '61+ días'], array_keys($buckets));
        foreach ($buckets as $monto) {
            self::assertGreaterThanOrEqual(0.0, $monto);
        }

        $sumaBuckets = array_sum($buckets);
        $sumaIndependiente = (float) Database::connection()->query(
            "SELECT COALESCE(SUM(saldo_usd), 0) FROM (
                SELECT GREATEST(
                    b.monto - COALESCE((SELECT SUM(p.monto) FROM pagos p WHERE p.boleta_id = b.id AND NOT p.anulada), 0), 0
                ) * m.tasa_a_usd AS saldo_usd
                FROM boletas b JOIN monedas m ON m.codigo = b.moneda_codigo
                WHERE NOT b.anulada
            ) sub WHERE saldo_usd > 0.01"
        )->fetchColumn();

        self::assertEqualsWithDelta($sumaIndependiente, $sumaBuckets, 0.05);
    }

    /**
     * La cartera se suma en SQL con los mismos tramos que tramoDeAntiguedad()
     * (los dos salen de la misma lista): una boleta impaga que vence hace N dias
     * tiene que caer en el tramo que dice esa funcion, bordes incluidos (vence
     * hoy = al dia; hace 1, 30, 31, 60 y 61 dias).
     */
    public function testCadaBoletaImpagaCaeEnElTramoQueDiceTramoDeAntiguedad(): void
    {
        $cliente = (new ClienteRepository())->porId(1);
        self::assertNotNull($cliente, 'este test asume que el cliente #1 existe (lo trae el seed)');
        $tasa = (float) Database::connection()
            ->query("SELECT tasa_a_usd FROM monedas WHERE codigo = '{$cliente['moneda_codigo']}'")
            ->fetchColumn();
        $repo = new IngresosYCobrosRepository();

        foreach ([-5, 0, 1, 30, 31, 60, 61, 400] as $diasVencida) {
            $antes = (new CarteraAbierta())->carteraPorAntiguedad();
            (new BoletaRepository())->crear([
                'cliente_id' => 1,
                'concepto' => 'Test de tramos de antiguedad',
                'monto' => 1000,
                'moneda_codigo' => $cliente['moneda_codigo'],
                'fecha_emision' => date('Y-m-d', strtotime('-500 days')),
                // «%+d» pone el signo explicito: con «--5 days» (vence dentro de 5) el resultado depende de la version de PHP
                'fecha_vencimiento' => date('Y-m-d', strtotime(sprintf('%+d days', -$diasVencida))),
            ]);
            $despues = (new CarteraAbierta())->carteraPorAntiguedad();

            $cambios = [];
            foreach ($antes as $tramo => $total) {
                if (abs($despues[$tramo] - $total) > 0.005) {
                    $cambios[$tramo] = $despues[$tramo] - $total;
                }
            }

            self::assertSame(
                [CarteraAbierta::tramoDeAntiguedad($diasVencida)],
                array_keys($cambios),
                "una boleta que vence hace {$diasVencida} dias tiene que sumar solo en su tramo"
            );
            self::assertEqualsWithDelta(1000 * $tasa, reset($cambios), 0.05);
        }
    }

    /**
     * «Un centavo o menos cuenta como cero» se mide en la moneda de la boleta, igual que en el listado (ESTADO_SQL y
     * EstadoBoleta). La cartera lo medía ya convertido a dolares: 30 pesos colombianos (0,0075 USD) quedaban fuera
     * aunque el listado los mostrara vencidos, y 0,01 dinares kuwaitíes (0,0325 USD) entraban aunque el listado los
     * diera por pagados.
     */
    public function testElUmbralDeUnCentavoDeLaCarteraSeMideEnLaMonedaDeLaBoleta(): void
    {
        $repo = new IngresosYCobrosRepository();
        $boletas = new BoletaRepository();
        $vencimiento = date('Y-m-d', strtotime('-10 days'));
        $nueva = fn (string $moneda, string $monto) => $boletas->crear([
            'cliente_id' => 1,
            'concepto' => 'Test del umbral de un centavo',
            'monto' => $monto,
            'moneda_codigo' => $moneda,
            'fecha_emision' => date('Y-m-d', strtotime('-40 days')),
            'fecha_vencimiento' => $vencimiento,
        ]);
        $tasa = fn (string $moneda): float => (float) Database::connection()->query("SELECT tasa_a_usd FROM monedas WHERE codigo = '{$moneda}'")->fetchColumn();

        $antes = array_sum((new CarteraAbierta())->carteraPorAntiguedad());
        $nueva('COP', '30.00');
        $despuesDeLosPesos = array_sum((new CarteraAbierta())->carteraPorAntiguedad());
        $nueva('KWD', '0.01');
        $despuesDeLosDinares = array_sum((new CarteraAbierta())->carteraPorAntiguedad());

        self::assertSame('vencida', EstadoBoleta::calcular(30.0, 0.0, $vencimiento)['estado'], 'el listado muestra los 30 pesos como vencidos');
        self::assertEqualsWithDelta(30 * $tasa('COP'), $despuesDeLosPesos - $antes, 0.00001, '...y la cartera los cuenta, valgan lo que valgan en dolares');
        self::assertSame('pagada', EstadoBoleta::calcular(0.01, 0.0, $vencimiento)['estado'], 'el listado da por pagado el centavo de dinar');
        self::assertEqualsWithDelta(0.0, $despuesDeLosDinares - $despuesDeLosPesos, 0.00001, '...y la cartera no lo cuenta, aunque valga mas de un centavo de dolar');
    }

    public function testKpisTasaDeCobranzaEsCoherenteConFacturadoYCobrado(): void
    {
        $kpis = (new IngresosYCobrosRepository())->kpis('2000-01-01', '2100-01-01');

        self::assertGreaterThanOrEqual(0.0, $kpis['facturado']);
        self::assertGreaterThanOrEqual(0.0, $kpis['cobrado']);

        if ($kpis['facturado'] > 0) {
            self::assertEqualsWithDelta($kpis['cobrado'] / $kpis['facturado'], $kpis['tasa_cobranza'], 0.0001);
        } else {
            self::assertSame(0.0, $kpis['tasa_cobranza']);
        }
    }

    /**
     * La suma del grafico mensual tiene que dar exactamente el mismo numero
     * que el KPI de cobrado: son dos vistas del mismo dato, una al lado de
     * la otra en la pantalla. Un mes ya no puede "no existir" por no tener
     * pagos: si tuvo devoluciones, aparece igual (en negativo).
     */
    public function testLaSumaDeCobrosPorMesCoincideConElKpiDeCobrado(): void
    {
        $repo = new IngresosYCobrosRepository();
        $sumaMensual = array_sum(array_column($repo->cobrosPorMes('2000-01-01', '2100-01-01'), 'total'));

        self::assertEqualsWithDelta($repo->kpis('2000-01-01', '2100-01-01')['cobrado'], $sumaMensual, 0.05);
    }

    /**
     * Reproduce el bug real: una nota de credito en un mes sin ningun pago
     * se perdia del grafico (0 filas) mientras el KPI si la contaba, asi que
     * las dos cifras de la misma pantalla se contradecian.
     */
    public function testUnMesConSoloDevolucionesAparaceEnElGrafico(): void
    {
        $db = Database::connection();
        $boleta = $db->query('SELECT id, cliente_id, moneda_codigo FROM boletas ORDER BY id LIMIT 1')->fetch();
        self::assertNotFalse($boleta, 'este test asume que el seed dejo al menos una boleta');

        (new NotaCreditoRepository())->crear([
            'boleta_id' => $boleta['id'],
            'cliente_id' => $boleta['cliente_id'],
            'monto' => 1000.00,
            'moneda_codigo' => $boleta['moneda_codigo'],
            'fecha' => '1990-06-15',
            'motivo' => 'Nota de prueba ' . uniqid(),
        ]);

        $repo = new IngresosYCobrosRepository();
        $filas = $repo->cobrosPorMes('1990-01-01', '1990-12-31');

        self::assertCount(1, $filas, 'el mes con solo devoluciones tiene que aparecer igual');
        self::assertSame('1990-06', $filas[0]['mes']);
        self::assertLessThan(0.0, (float) $filas[0]['total'], 'un mes que solo devolvio plata da negativo');
        self::assertEqualsWithDelta(
            $repo->kpis('1990-01-01', '1990-12-31')['cobrado'],
            (float) $filas[0]['total'],
            0.05,
            'grafico y KPI tienen que decir lo mismo'
        );
    }

    /**
     * porMetodo() es bruto a proposito (responde "por que canal entro la
     * plata", y una devolucion no es un canal), mientras que cobrosPorMes()
     * va neto de notas de credito. La relacion entre los dos, entonces, es
     * bruto = neto + devoluciones; es lo que la pantalla de Pagos muestra
     * desglosado para que los numeros reconcilien a la vista.
     */
    public function testPorMetodoEsElBrutoYCobrosPorMesElNetoDeDevoluciones(): void
    {
        $repo = new IngresosYCobrosRepository();
        $totalPorMetodo = array_sum(array_column($repo->porMetodo('2000-01-01', '2100-01-01'), 'total'));
        $totalPorMes = array_sum(array_column($repo->cobrosPorMes('2000-01-01', '2100-01-01'), 'total'));
        $devoluciones = (new DevolucionesEnReportes())->totalEnRangoUsd('2000-01-01', '2100-01-01');

        self::assertEqualsWithDelta($totalPorMes + $devoluciones, $totalPorMetodo, 0.05);
    }

    public function testKpisDescuentaLasDevolucionesDelCobradoBruto(): void
    {
        $kpis = (new IngresosYCobrosRepository())->kpis('2000-01-01', '2100-01-01');

        self::assertEqualsWithDelta($kpis['cobrado_bruto'] - $kpis['devoluciones'], $kpis['cobrado'], 0.0001);
        self::assertGreaterThanOrEqual(0.0, $kpis['devoluciones']);
    }

    /** Cobrado y devuelto entero en el periodo: el resto de la coma flotante no puede quedar como un cobro (ni como un mes en negativo). */
    public function testLoCobradoYDevueltoEnteroDaCeroJusto(): void
    {
        $db = Database::connection();
        $db->exec('DELETE FROM notas_credito');
        $db->exec('UPDATE pagos SET anulada = TRUE');
        $cliente = (int) $db->query('SELECT id FROM clientes ORDER BY id LIMIT 1')->fetchColumn();
        $hoy = date('Y-m-d');

        foreach ([[10.1, 20.2], [7.0, 11.0], [33.33, 66.67]] as $montos) {
            $boleta = (new BoletaRepository())->crear([
                'cliente_id' => $cliente, 'concepto' => 'Se anula', 'monto' => array_sum($montos), 'moneda_codigo' => 'JPY',
                'fecha_emision' => $hoy, 'fecha_vencimiento' => $hoy,
            ]);
            foreach ($montos as $monto) {
                (new PagoRepository())->crear([
                    'boleta_id' => $boleta, 'cliente_id' => $cliente, 'monto' => $monto, 'moneda_codigo' => 'JPY', 'fecha_pago' => $hoy, 'metodo' => 'tarjeta',
                ]);
                $db->exec("UPDATE monedas SET tasa_a_usd = tasa_a_usd * 1.013 WHERE codigo = 'JPY'");
            }
            AnulacionDeBoleta::anular($boleta);

            self::assertEquals(0, (new IngresosYCobrosRepository())->kpis($hoy, $hoy)['cobrado']);
            self::assertEquals([0], array_column((new IngresosYCobrosRepository())->cobrosPorMes($hoy, $hoy), 'total'));
        }
    }
}
