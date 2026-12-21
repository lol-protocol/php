<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Consulta\Busqueda;
use App\Dominio\Dinero;
use App\Dominio\EstadoBoleta;
use App\Nucleo\Database;
use App\Vista\Paginacion;
use Generator;
use PDO;

/**
 * El listado de la pantalla de Cobros (y su exportacion a CSV): las boletas de un rango de emision, con sus filtros de estado y de cliente.
 *
 * @phpstan-import-type Pagina from Paginacion
 */
final class ListadoDeBoletas
{
    /**
     * La regla de EstadoBoleta::calcular() escrita en SQL, para filtrar y
     * paginar por estado en la base (ver listado()). Es la misma regla dos
     * veces, asi que EstadoBoletaSqlTest las compara con todos los bordes:
     * quien cambie una tiene que cambiar la otra o ese test falla. Se aplica
     * sobre boletas_con_saldo, que es de donde sale b.pagado.
     */
    public const ESTADO_SQL = "CASE WHEN b.anulada THEN 'anulada'
                                    WHEN round(b.monto - b.pagado, 3) <= " . Dinero::UN_CENTAVO . " THEN 'pagada'
                                    WHEN b.fecha_vencimiento < CURRENT_DATE THEN 'vencida'
                                    WHEN b.pagado > 0 THEN 'parcial'
                                    ELSE 'pendiente' END";

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Listado paginado para la pantalla de Cobros. Incluye anuladas (con su
     * badge) salvo que se filtre explicitamente por otro estado.
     *
     * El estado (pagada/parcial/pendiente/vencida/anulada) no se guarda en la
     * base: el que muestra cada fila lo calcula EstadoBoleta a partir de los
     * pagos aplicados. Para filtrar por estado y paginar sin traer todo el rango
     * a PHP, la misma regla esta escrita en SQL (ESTADO_SQL). Antes ese camino
     * leia todas las boletas del rango, las filtraba en un array y recien ahi
     * cortaba la pagina: con 120 mil boletas el limite de memoria de PHP no
     * alcanzaba y la pantalla salia en blanco con un 500 (lo vigila
     * RendimientoAEscalaTest).
     *
     * @return Pagina
     */
    public function pagina(string $desde, string $hasta, ?string $estado = null, ?string $cliente = null, int $pagina = 1): array
    {
        $consulta = $this->consultaDelListado($desde, $hasta, $estado, $cliente);

        $resultado = Paginacion::consultar(
            $this->db,
            columnas: $consulta['columnas'],
            desde: $consulta['desde'],
            orden: $consulta['orden'],
            params: $consulta['params'],
            pagina: $pagina,
            desdeDelConteo: $consulta['desdeDelConteo'],
        );
        $resultado['filas'] = EstadoBoleta::enFilas($resultado['filas']);

        return $resultado;
    }

    /**
     * TODAS las boletas que listado() mostraria con esos filtros (todas las paginas), de
     * a una y en el mismo orden, para exportarlas: ver Paginacion::recorrer().
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function todas(string $desde, string $hasta, ?string $estado = null, ?string $cliente = null): Generator
    {
        $consulta = $this->consultaDelListado($desde, $hasta, $estado, $cliente);

        foreach (Paginacion::recorrer($this->db, $consulta['columnas'], $consulta['desde'], $consulta['orden'], $consulta['params']) as $fila) {
            yield EstadoBoleta::enFilas([$fila])[0];
        }
    }

    /**
     * La consulta del listado de Cobros, armada una sola vez para que la pagina que se ve y
     * lo que se exporta no puedan discrepar en filtros ni en orden.
     *
     * @return array{columnas: string, desde: string, orden: string, params: array<string, string>, desdeDelConteo: string}
     */
    private function consultaDelListado(string $desde, string $hasta, ?string $estado, ?string $cliente): array
    {
        $params = [':desde' => $desde, ':hasta' => $hasta];
        [$filtroCliente, $paramsCliente] = Busqueda::filtro($cliente, ['c.nombre'], 'cliente', ' AND ');
        $params += $paramsCliente;

        // Sin filtro de estado el conteo no necesita los pagos (ni la vista que los suma por boleta).
        $filtroEstado = '';
        $tablaDelConteo = 'boletas';
        if ($estado !== null && $estado !== '') {
            $filtroEstado = ' AND ' . self::ESTADO_SQL . ' = :estado';
            $tablaDelConteo = 'boletas_con_saldo';
            $params[':estado'] = $estado;
        }

        $where = " WHERE b.fecha_emision BETWEEN :desde AND :hasta{$filtroCliente}{$filtroEstado}";

        return [
            'columnas' => 'b.id, b.concepto, b.monto, b.moneda_codigo, b.fecha_emision, b.fecha_vencimiento, b.anulada,
                    c.id AS cliente_id, c.nombre AS cliente, b.pagado',
            'desde' => "boletas_con_saldo b JOIN clientes c ON c.id = b.cliente_id{$where}",
            // El desempate por id da un orden total: sin el, dos boletas del mismo dia
            // podian cambiar de lugar entre la pagina 1 y la 2.
            'orden' => 'b.fecha_emision DESC, b.id DESC',
            'params' => $params,
            'desdeDelConteo' => "{$tablaDelConteo} b JOIN clientes c ON c.id = b.cliente_id{$where}",
        ];
    }
}
