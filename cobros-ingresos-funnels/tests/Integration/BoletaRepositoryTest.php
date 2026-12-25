<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Operaciones\RegistroDePago;
use App\Dominio\ValidacionDeMontos;
use App\Nucleo\Database;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Pagos\PagoRepository;

/**
 * Corre contra la base configurada por las env vars DB_*. Requiere haber
 * corrido antes `php bin/recrear_con_datos_de_ejemplo.php` (mismas variables) para tener datos.
 * Aquí, los filtros y los importes de las boletas. La paginación se prueba en BoletaPaginacionTest, el orden de la
 * ficha en FichaDeClienteOrdenTest y el reporting de ingresos en IngresosYCobrosRepositoryTest.
 */
final class BoletaRepositoryTest extends BoletaRepositoryTestCase
{
    public function testListadoFiltradoPorEstadoSoloDevuelveEseEstado(): void
    {
        $repo = new BoletaRepository();
        $vencidas = $repo->listado('2000-01-01', '2100-01-01', 'vencida')['filas'];

        foreach ($vencidas as $boleta) {
            self::assertSame('vencida', $boleta['estado']);
            self::assertLessThan(date('Y-m-d'), $boleta['fecha_vencimiento']);
        }
    }

    public function testFiltroPorClienteSoloDevuelveEseCliente(): void
    {
        $repo = new BoletaRepository();
        $todas = $repo->listado('2000-01-01', '2100-01-01')['filas'];
        if ($todas === []) {
            self::markTestSkipped('No hay boletas seedeadas para probar el filtro.');
        }

        $nombreCliente = $todas[0]['cliente'];
        $filtradas = $repo->listado('2000-01-01', '2100-01-01', null, $nombreCliente)['filas'];

        self::assertNotEmpty($filtradas);
        foreach ($filtradas as $b) {
            self::assertSame($nombreCliente, $b['cliente']);
        }
    }

    public function testListadoFiltradoPorEstadoAnuladaDevuelveSoloAnuladas(): void
    {
        // El filtro por estado se aplica antes de paginar, asi que esto no
        // depende de en que pagina (ni en que orden) hayan caido las anuladas.
        $repo = new BoletaRepository();
        $soloAnuladas = $repo->listado('2000-01-01', '2100-01-01', 'anulada')['filas'];

        if ($soloAnuladas === []) {
            self::markTestSkipped('No hay boletas anuladas seedeadas para probar el filtro.');
        }

        foreach ($soloAnuladas as $b) {
            self::assertTrue((bool) $b['anulada']);
            self::assertSame('anulada', $b['estado'], 'una boleta anulada siempre muestra ese estado, sin importar el saldo');
        }
    }

    /**
     * El filtro de estado se resuelve en SQL con la misma regla que el estado
     * que muestra cada fila (EstadoBoleta; EstadoBoletaSqlTest compara las dos en
     * todos los bordes). Con los cinco estados presentes a la vez, cada filtro
     * devuelve exactamente las boletas de su estado, pagina bien, se combina con
     * el filtro por cliente y entre los cinco se reparten todas. Incluye el caso
     * de precedencia: una boleta con un pago parcial pero ya vencida es "vencida".
     */
    public function testCadaFiltroDeEstadoDevuelveExactamenteLasBoletasDeEseEstado(): void
    {
        $cliente = $this->clienteUno();

        $fecha = '1903-03-03';
        $vencida = '1903-04-02';
        $futuro = date('Y-m-d', strtotime('+10 days'));
        $repo = new BoletaRepository();
        $pagos = new PagoRepository();
        $crear = function (string $vencimiento, float $pagado = 0.0, bool $anular = false) use ($repo, $pagos, $cliente, $fecha): void {
            $id = $this->crearBoleta($cliente, $fecha, $vencimiento, concepto: 'Test de filtro de estado');
            if ($pagado > 0) {
                $pagos->crear([
                    'boleta_id' => $id,
                    'cliente_id' => 1,
                    'monto' => $pagado,
                    'moneda_codigo' => $cliente['moneda_codigo'],
                    'fecha_pago' => $fecha,
                    'metodo' => 'transferencia',
                ]);
            }
            if ($anular) {
                $repo->anularSiEstabaActiva($id);
            }
        };

        for ($i = 0; $i < 24; $i++) {
            $crear($vencida);                 // vencida: sin pagos
        }
        $crear($vencida, 40.0);               // vencida aunque tenga un pago parcial
        $crear($vencida, 40.0);
        for ($i = 0; $i < 3; $i++) {
            $crear($vencida, 100.0);          // pagada completa, aunque ya haya vencido
        }
        $crear($futuro, 40.0);                // parcial: tiene un pago y todavia no vence
        $crear($futuro, 40.0);
        for ($i = 0; $i < 4; $i++) {
            $crear($futuro);                  // pendiente
        }
        $crear($futuro, 0.0, true);           // anulada

        $esperado = ['vencida' => 26, 'pagada' => 3, 'parcial' => 2, 'pendiente' => 4, 'anulada' => 1];
        foreach ($esperado as $estado => $cantidad) {
            $listado = $repo->listado($fecha, $fecha, $estado);
            self::assertSame($cantidad, $listado['total'], "total de boletas {$estado}");
            foreach ($listado['filas'] as $fila) {
                self::assertSame($estado, $fila['estado'], "una fila de {$estado} muestra otro estado");
            }
        }
        self::assertSame(array_sum($esperado), $repo->listado($fecha, $fecha)['total'], 'los cinco estados se reparten todas las boletas');

        $pagina1 = $repo->listado($fecha, $fecha, 'vencida', null, 1);
        $pagina2 = $repo->listado($fecha, $fecha, 'vencida', null, 2);
        self::assertSame(2, $pagina1['totalPaginas']);
        self::assertCount(\App\Vista\Paginacion::POR_PAGINA, $pagina1['filas']);
        self::assertCount(1, $pagina2['filas']);
        self::assertEmpty(array_intersect(array_column($pagina1['filas'], 'id'), array_column($pagina2['filas'], 'id')));

        self::assertSame(26, $repo->listado($fecha, $fecha, 'vencida', $cliente['nombre'])['total'], 'estado y cliente a la vez');
        self::assertSame(0, $repo->listado($fecha, $fecha, 'vencida', 'Nadie se llama asi ' . uniqid())['total']);
    }

    /**
     * pagado y saldo salen de la vista boletas_con_saldo, que reemplazo a
     * cuatro copias de la misma subconsulta. Un pago anulado no cuenta: es la
     * regla que antes habia que mantener igual en los cuatro lugares.
     */
    public function testPagadoYSaldoSoloCuentanLosPagosVigentes(): void
    {
        $cliente = $this->clienteUno();

        $boletas = new BoletaRepository();
        $id = $this->crearBoleta($cliente, '2020-01-01', '2020-02-01', 1000, 'Boleta de prueba de saldo');
        $pagos = new PagoRepository();
        $datosPago = ['boleta_id' => $id, 'cliente_id' => 1, 'moneda_codigo' => $cliente['moneda_codigo'], 'fecha_pago' => '2020-01-10', 'metodo' => 'tarjeta'];
        $pagos->crear($datosPago + ['monto' => 300]);
        $anulado = $pagos->crear($datosPago + ['monto' => 200]);
        $pagos->anularSiEstabaActiva($anulado);

        $boleta = $boletas->porId($id);

        self::assertNotNull($boleta);
        self::assertEqualsWithDelta(300.0, (float) $boleta['pagado'], 0.001);
        self::assertEqualsWithDelta(700.0, $boleta['saldo'], 0.001);
        self::assertSame('2020-01-10', $boleta['primer_pago']);
    }

    public function testElMontoMaximoSeGuardaExacto(): void
    {
        $repo = new BoletaRepository();
        $clienteId = (int) Database::connection()->query('SELECT MIN(id) FROM clientes WHERE anonimizado_en IS NULL')->fetchColumn();

        $id = $repo->crear([
            'cliente_id' => $clienteId, 'concepto' => 'Grande', 'monto' => ValidacionDeMontos::MONTO_MAXIMO, 'moneda_codigo' => 'KWD',
            'fecha_emision' => date('Y-m-d'), 'fecha_vencimiento' => date('Y-m-d'),
        ]);

        self::assertSame('999999999999.999', $repo->porId($id)['monto'] ?? null);
    }

    /** Un id negativo no es un anticipo ni una boleta: llegaba a la base y volvia como un 500. */
    public function testUnPagoContraUnaBoletaNegativaVuelveConSuMensaje(): void
    {
        $clienteId = (int) Database::connection()->query('SELECT MIN(id) FROM clientes WHERE anonimizado_en IS NULL')->fetchColumn();
        $cliente = (new ClienteRepository())->porId($clienteId);

        $resultado = RegistroDePago::registrar(str_repeat('c', 64), $cliente, $clienteId, -1, 10.0, date('Y-m-d'), 'transferencia');

        self::assertSame(['error' => 'La boleta elegida no es válida para este cliente.'], $resultado);
    }
}
