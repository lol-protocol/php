<?php

declare(strict_types=1);

namespace App\Repositories\Boletas;

use App\Repositories\Consultas;
use App\Consulta\Busqueda;
use App\Dominio\Dinero;
use App\Dominio\EstadoBoleta;
use App\Vista\Paginacion;
use Generator;

/**
 * El listado de la pantalla de Cobros (y su CSV): las boletas de un rango de emision, con filtros de estado y de cliente. Ver docs/LISTADO-DE-BOLETAS.md.
 *
 * @phpstan-import-type Pagina from Paginacion
 */
final class ListadoDeBoletas
{
    use Consultas;

    /** La regla de EstadoBoleta::calcular() en SQL; EstadoBoletaSqlTest las compara, asi que cambiar una obliga a cambiar la otra. docs/LISTADO-DE-BOLETAS.md. */
    public const ESTADO_SQL = "CASE WHEN b.anulada THEN 'anulada'
                                    WHEN round(b.monto - b.pagado, 3) <= " . Dinero::UN_CENTAVO . " THEN 'pagada'
                                    WHEN b.fecha_vencimiento < CURRENT_DATE THEN 'vencida'
                                    WHEN b.pagado > 0 THEN 'parcial'
                                    ELSE 'pendiente' END";

    /**
     * Una pagina del listado de Cobros; incluye anuladas salvo que se filtre por otro estado. Por que el estado se filtra en SQL: docs/LISTADO-DE-BOLETAS.md.
     *
     * @return Pagina
     */
    public function pagina(string $desde, string $hasta, ?string $estado = null, ?string $cliente = null, int $pagina = 1): array
    {
        $consulta = $this->consultaDelListado($desde, $hasta, $estado, $cliente);

        $resultado = Paginacion::consultarArmada($this->db, $consulta, $pagina);
        $resultado['filas'] = EstadoBoleta::enFilas($resultado['filas']);

        return $resultado;
    }

    /** @return Generator<int, array<string, mixed>> todas las boletas que pagina() mostraria con esos filtros, de a una y en el mismo orden */
    public function exportar(string $desde, string $hasta, ?string $estado = null, ?string $cliente = null): Generator
    {
        $consulta = $this->consultaDelListado($desde, $hasta, $estado, $cliente);

        foreach (Paginacion::recorrerArmada($this->db, $consulta) as $fila) {
            yield EstadoBoleta::enFilas([$fila])[0];
        }
    }

    /**
     * Una sola consulta para la pagina y el CSV, para que no discrepen en filtros ni en orden.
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
            // El desempate por id da un orden total entre paginas.
            'orden' => 'b.fecha_emision DESC, b.id DESC',
            'params' => $params,
            'desdeDelConteo' => "{$tablaDelConteo} b JOIN clientes c ON c.id = b.cliente_id{$where}",
        ];
    }
}
