<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Cartera\CarteraAbierta;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Cartera\CobranzaRepository;
use App\Repositories\Cartera\FlujoDeCajaRepository;
use App\Repositories\Funnel\FunnelRepository;

/**
 * Lo que tarda una pantalla con 100 mil boletas no se ve con las ~130 que deja
 * el seed, pero lo que gasta de memoria si se puede medir con pocas: estos tests
 * cargan 30 mil boletas (la mitad pagadas) y exigen que la pantalla no las traiga
 * a PHP. Dos casos reales a escala: el filtro de estado de Cobros traia todo el
 * rango y lo filtraba en un array (con 120 mil boletas, 128 MB no alcanzaban y la
 * pagina salia en blanco con un 500), y la cartera por antiguedad leia todas las
 * boletas para sumarlas en un foreach (58 MB con 117 mil).
 *
 * Es transaccional como los demas: las 30 mil filas se deshacen al terminar.
 */
final class RendimientoAEscalaTest extends IntegracionTestCase
{
    private const BOLETAS = 30000;
    private const USUARIOS = 30000;
    private const MONTO = '100.00';
    private const EMISION = '1902-02-02';

    /** Carga las boletas del cliente #1 (la mitad pagadas) y devuelve la moneda en que quedaron. */
    private function cargarBoletas(): string
    {
        $cliente = (new ClienteRepository())->porId(1);
        self::assertNotNull($cliente, 'este test asume que el cliente #1 existe (lo trae el seed)');
        $moneda = $cliente['moneda_codigo'];

        $db = Database::connection();
        $db->exec(
            "INSERT INTO boletas (cliente_id, concepto, monto, moneda_codigo, fecha_emision, fecha_vencimiento)
             SELECT 1, 'Test de escala', " . self::MONTO . ", '{$moneda}', DATE '" . self::EMISION . "', DATE '1902-03-04'
             FROM generate_series(1, " . self::BOLETAS . ')'
        );
        // Las de id par, pagadas completas; el resto queda con todo el saldo pendiente y vencido desde hace anios.
        $db->exec(
            "INSERT INTO pagos (boleta_id, cliente_id, monto, moneda_codigo, fecha_pago, metodo)
             SELECT id, cliente_id, monto, moneda_codigo, DATE '1902-02-10', 'transferencia'
             FROM boletas WHERE concepto = 'Test de escala' AND id % 2 = 0"
        );

        return $moneda;
    }

    /** Bytes de memoria que sube el pico mientras corre $operacion. */
    private function picoDeMemoria(callable $operacion): int
    {
        gc_collect_cycles();
        memory_reset_peak_usage();
        $base = memory_get_usage();
        $operacion();

        return memory_get_peak_usage() - $base;
    }

    public function testElFiltroDeEstadoPaginaEnSqlYNoTraeElRangoCompletoAPhp(): void
    {
        $this->cargarBoletas();
        $repo = new BoletaRepository();
        $listado = null;

        $pico = $this->picoDeMemoria(function () use ($repo, &$listado): void {
            $listado = $repo->listado(self::EMISION, self::EMISION, 'pagada');
        });

        self::assertIsArray($listado);
        self::assertSame(self::BOLETAS / 2, $listado['total']);
        self::assertCount(\App\Vista\Paginacion::POR_PAGINA, $listado['filas']);
        self::assertSame((int) ceil(self::BOLETAS / 2 / \App\Vista\Paginacion::POR_PAGINA), $listado['totalPaginas']);
        self::assertLessThan(
            8 * 1024 * 1024,
            $pico,
            sprintf('filtrar por estado gasto %.1f MB: esta trayendo las %d boletas a PHP', $pico / 1048576, self::BOLETAS)
        );
    }

    public function testLaCarteraPorAntiguedadSeSumaEnSqlYNoTraeLasBoletasAPhp(): void
    {
        $repo = new CarteraAbierta();
        $antes = $repo->carteraPorAntiguedad();
        $moneda = $this->cargarBoletas();
        $despues = [];

        $pico = $this->picoDeMemoria(function () use ($repo, &$despues): void {
            $despues = $repo->carteraPorAntiguedad();
        });

        $tasa = (float) Database::connection()->query("SELECT tasa_a_usd FROM monedas WHERE codigo = '{$moneda}'")->fetchColumn();
        $pendienteEnUsd = (self::BOLETAS / 2) * (float) self::MONTO * $tasa;
        self::assertEqualsWithDelta(
            $pendienteEnUsd,
            $despues['61+ días'] - $antes['61+ días'],
            0.05,
            'las boletas impagas de 1902 suman su saldo en el tramo mas viejo'
        );
        foreach (['Al día', '1-30 días', '31-60 días'] as $tramo) {
            self::assertEqualsWithDelta($antes[$tramo], $despues[$tramo], 0.05, "el tramo {$tramo} no tiene que cambiar");
        }
        self::assertLessThan(
            3 * 1024 * 1024,
            $pico,
            sprintf('la cartera gasto %.1f MB: esta leyendo todas las boletas en PHP', $pico / 1048576)
        );
    }

    /**
     * La lista de cobranza agrupa por cliente en SQL: con 15 mil boletas impagas de un
     * mismo cliente da una sola fila con su suma, y no las trae a PHP para sumarlas.
     */
    public function testLaCobranzaSeAgrupaEnSqlYNoTraeLasBoletasAPhp(): void
    {
        $repo = new CobranzaRepository();
        $antes = $this->filaDelCliente1($repo);
        $moneda = $this->cargarBoletas();
        $despues = [];
        $resumen = [];

        $pico = $this->picoDeMemoria(function () use ($repo, &$despues, &$resumen): void {
            $despues = $this->filaDelCliente1($repo);
            $resumen = $repo->resumen();
        });

        $tasa = (float) Database::connection()->query("SELECT tasa_a_usd FROM monedas WHERE codigo = '{$moneda}'")->fetchColumn();
        $impagas = self::BOLETAS / 2;
        self::assertSame(($antes['boletas'] ?? 0) + $impagas, (int) $despues['boletas'], 'las boletas impagas se cuentan en la fila del cliente');
        self::assertEqualsWithDelta(
            (float) ($antes['saldo_usd'] ?? 0) + $impagas * (float) self::MONTO * $tasa,
            (float) $despues['saldo_usd'],
            0.05,
            'su saldo suma el de todas'
        );
        self::assertGreaterThan(0.0, $resumen['vencido_usd']);
        self::assertLessThan(
            3 * 1024 * 1024,
            $pico,
            sprintf('la cobranza gasto %.1f MB: esta leyendo todas las boletas en PHP', $pico / 1048576)
        );
    }

    /**
     * El flujo de caja reparte la cartera por mes en SQL: con 15 mil boletas impagas (todas vencidas hace
     * anios) responde con sus 8 cubetas y no trae las boletas a PHP para repartirlas.
     */
    public function testElFlujoDeCajaSeAgrupaEnSqlYNoTraeLasBoletasAPhp(): void
    {
        $repo = new FlujoDeCajaRepository();
        $antes = $repo->cubetas()[0];
        $moneda = $this->cargarBoletas();
        $despues = [];

        $pico = $this->picoDeMemoria(function () use ($repo, &$despues): void {
            $despues = $repo->cubetas();
        });

        $tasa = (float) Database::connection()->query("SELECT tasa_a_usd FROM monedas WHERE codigo = '{$moneda}'")->fetchColumn();
        $impagas = self::BOLETAS / 2;
        self::assertCount(FlujoDeCajaRepository::MESES_POR_DEFECTO + 2, $despues);
        self::assertSame($antes['boletas'] + $impagas, $despues[0]['boletas'], 'las impagas de 1902 estan en «ya vencido»');
        self::assertEqualsWithDelta($antes['saldo_usd'] + $impagas * (float) self::MONTO * $tasa, $despues[0]['saldo_usd'], 0.05);
        self::assertLessThan(
            3 * 1024 * 1024,
            $pico,
            sprintf('el flujo de caja gasto %.1f MB: esta leyendo todas las boletas en PHP', $pico / 1048576)
        );
    }

    /**
     * Los ingresos por canal agrupan en SQL: con 30 mil usuarios del funnel (los de un solo dia de 1902, para no mezclarse
     * con el seed) responden con las filas de sus canales y no traen los usuarios a PHP para sumarlos.
     */
    public function testLosIngresosPorCanalSeAgrupanEnSqlYNoTraenLosUsuariosAPhp(): void
    {
        $db = Database::connection();
        $db->exec(
            "INSERT INTO usuarios_funnel (nombre, email, canal, pais_codigo, ciudad, idioma, genero, rango_de_edad, fecha_visita)
             SELECT 'Visitante ' || n, 'escala-' || n || '@example.com',
                    (ARRAY['ads', 'email', 'organico'])[1 + n % 3], 'US', 'Miami', 'Ingles', 'No especifica', '35-44', DATE '1902-02-02'
             FROM generate_series(1, " . self::USUARIOS . ') n'
        );
        $repo = new FunnelRepository();
        $resultado = [];

        $pico = $this->picoDeMemoria(function () use ($repo, &$resultado): void {
            $resultado = $repo->ingresosPorCanal('1902-02-02', '1902-02-02');
        });

        self::assertCount(3, $resultado['filas']);
        self::assertSame(self::USUARIOS, $resultado['total']['visitantes']);
        self::assertSame(0.0, $resultado['total']['cobrado_usd'], 'son visitantes, ninguno compro');
        self::assertLessThan(
            3 * 1024 * 1024,
            $pico,
            sprintf('los ingresos por canal gastaron %.1f MB: estan leyendo todos los usuarios en PHP', $pico / 1048576)
        );
    }

    /**
     * Exportar todas las boletas del rango no las junta en memoria: el recorrido por lotes
     * (Paginacion::recorrer) trae mil por vez y las va entregando de a una. Con un fetchAll()
     * las 30 mil quedaban juntas en un arreglo (con 120 mil, el limite de memoria de PHP).
     */
    public function testExportarTodasLasBoletasNoLasJuntaEnMemoria(): void
    {
        $this->cargarBoletas();
        $repo = new BoletaRepository();
        $contadas = 0;
        $pagadas = 0;

        $pico = $this->picoDeMemoria(function () use ($repo, &$contadas, &$pagadas): void {
            foreach ($repo->exportar(self::EMISION, self::EMISION) as $boleta) {
                $contadas++;
                $pagadas += $boleta['estado'] === 'pagada' ? 1 : 0;
            }
        });

        self::assertSame(self::BOLETAS, $contadas, 'salen todas, no una pagina');
        self::assertSame(self::BOLETAS / 2, $pagadas, 'cada una con su estado calculado');
        self::assertLessThan(
            3 * 1024 * 1024,
            $pico,
            sprintf('la exportacion gasto %.1f MB: esta juntando todas las boletas en PHP', $pico / 1048576)
        );
    }

    /** La fila del cliente #1 en la lista (todas las paginas), o un arreglo vacio si todavia no debe nada. */
    private function filaDelCliente1(CobranzaRepository $repo): array
    {
        $pagina = 1;
        do {
            $listado = $repo->listado('todos', 'cliente', $pagina);
            foreach ($listado['filas'] as $fila) {
                if ((int) $fila['cliente_id'] === 1) {
                    return $fila;
                }
            }
            $pagina++;
        } while ($pagina <= $listado['totalPaginas']);

        return [];
    }
}
