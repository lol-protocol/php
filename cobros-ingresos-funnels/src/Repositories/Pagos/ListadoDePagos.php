<?php

declare(strict_types=1);

namespace App\Repositories\Pagos;

use App\Consulta\Busqueda;
use App\Nucleo\Database;
use App\Vista\Paginacion;
use Generator;
use PDO;

/**
 * El listado de la pantalla de Pagos y su descarga CSV: los dos salen de la misma consulta, armada una sola vez, para que
 * lo que se ve y lo que se exporta no puedan discrepar en filtros ni en orden. Salio de PagoRepository, que conserva
 * listado() y exportar() delegando aca, y guarda, edita y busca los pagos.
 *
 * @phpstan-import-type Pagina from Paginacion
 */
final class ListadoDePagos
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Una pagina del listado de la pantalla de Pagos. Incluye los anulados
     * (marcados) para no perder el rastro de la correccion.
     *
     * @return Pagina
     */
    public function pagina(string $desde, string $hasta, ?string $cliente = null, int $pagina = 1): array
    {
        $consulta = $this->consultaDelListado($desde, $hasta, $cliente);

        return Paginacion::consultarArmada($this->db, $consulta, $pagina);
    }

    /**
     * TODOS los pagos que pagina() mostraria con esos filtros (todas las paginas), de a
     * uno y en el mismo orden, para exportarlos: ver Paginacion::recorrer().
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function exportar(string $desde, string $hasta, ?string $cliente = null): Generator
    {
        $consulta = $this->consultaDelListado($desde, $hasta, $cliente);

        return Paginacion::recorrerArmada($this->db, $consulta);
    }

    /**
     * La consulta del listado de Pagos, armada una sola vez para que la pagina que se ve y
     * lo que se exporta no puedan discrepar en filtros ni en orden.
     *
     * @return array{columnas: string, desde: string, orden: string, params: array<string, string>}
     */
    private function consultaDelListado(string $desde, string $hasta, ?string $cliente): array
    {
        $params = [':desde' => $desde, ':hasta' => $hasta];
        [$filtroCliente, $paramsCliente] = Busqueda::filtro($cliente, ['c.nombre'], 'cliente', ' AND ');
        $params += $paramsCliente;

        return [
            'columnas' => 'p.id, p.monto, p.moneda_codigo, p.fecha_pago, p.metodo, p.boleta_id, p.anulada,
                    c.id AS cliente_id, c.nombre AS cliente',
            'desde' => "pagos p JOIN clientes c ON c.id = p.cliente_id
             WHERE p.fecha_pago BETWEEN :desde AND :hasta{$filtroCliente}",
            'orden' => 'p.fecha_pago DESC, p.id DESC',
            'params' => $params,
        ];
    }
}
