<?php

declare(strict_types=1);

namespace App\Repositories\Boletas;

use App\Repositories\Anulable;
use App\Repositories\Consultas;
use App\Dominio\Dinero;
use App\Dominio\EstadoBoleta;
use App\Vista\Paginacion;
use Generator;

/**
 * CRUD de boletas. El reporting de ingresos vive en IngresosYCobrosRepository.
 *
 * @phpstan-import-type Pagina from Paginacion
 */
final class BoletaRepository
{
    use Anulable, Consultas;

    /** El filtro de estado de Cobros en SQL: lo define ListadoDeBoletas, que es quien lo usa. */
    public const ESTADO_SQL = ListadoDeBoletas::ESTADO_SQL;

    private string $tablaAnulable = 'boletas';

    /** Alta manual de una boleta. Devuelve el id creado. */
    public function crear(array $datos): int
    {
        return (int) $this->valor(
            'INSERT INTO boletas (cliente_id, concepto, monto, moneda_codigo, fecha_emision, fecha_vencimiento)
             VALUES (:cliente_id, :concepto, :monto, :moneda_codigo, :fecha_emision, :fecha_vencimiento)
             RETURNING id',
            [
                ':cliente_id' => $datos['cliente_id'],
                ':concepto' => $datos['concepto'],
                ':monto' => Dinero::paraLaBase($datos['monto']),
                ':moneda_codigo' => $datos['moneda_codigo'],
                ':fecha_emision' => $datos['fecha_emision'],
                ':fecha_vencimiento' => $datos['fecha_vencimiento'],
            ]
        );
    }

    /**
     * Incluye pagado/saldo (igual que listado()/porCliente()) para poder
     * validar sobrepagos, y primer_pago para no dejar mover la emision por
     * delante de los pagos que la boleta ya tiene. Los tres salen de la vista
     * boletas_con_saldo, la unica definicion de "cuanto se pago" (ver la
     * migracion 003).
     */
    public function porId(int $id): ?array
    {
        $fila = $this->fila(
            "SELECT b.*, c.nombre AS cliente
             FROM boletas_con_saldo b JOIN clientes c ON c.id = b.cliente_id
             WHERE b.id = :id",
            [':id' => $id]
        );
        if ($fila === null) {
            return null;
        }
        $fila['saldo'] = round((float) $fila['saldo'], 3);
        return $fila;
    }

    /** Edita concepto/monto/fechas. No se puede reasignar el cliente ni la moneda. */
    public function actualizar(int $id, array $datos): void
    {
        $this->ejecutar(
            'UPDATE boletas SET concepto = :concepto, monto = :monto,
                fecha_emision = :fecha_emision, fecha_vencimiento = :fecha_vencimiento
             WHERE id = :id',
            [
                ':id' => $id,
                ':concepto' => $datos['concepto'],
                ':monto' => Dinero::paraLaBase($datos['monto']),
                ':fecha_emision' => $datos['fecha_emision'],
                ':fecha_vencimiento' => $datos['fecha_vencimiento'],
            ]
        );
    }

    /**
     * Todo el historial de boletas de un cliente puntual (para su ficha), sin
     * filtro de fecha. Incluye las anuladas (quedan marcadas, no se ocultan).
     * Las mas recientes primero; a igual fecha, la de mayor id (la cargada
     * despues): sin ese desempate el SQL no promete ningun orden entre ellas.
     */
    public function porCliente(int $clienteId): array
    {
        return EstadoBoleta::enFilas($this->filas(
            "SELECT b.id, b.concepto, b.monto, b.moneda_codigo, b.fecha_emision, b.fecha_vencimiento, b.anulada, b.pagado
             FROM boletas_con_saldo b
             WHERE b.cliente_id = :id
             ORDER BY b.fecha_emision DESC, b.id DESC",
            [':id' => $clienteId]
        ));
    }

    /**
     * Listado paginado para la pantalla de Cobros (con anuladas, salvo que se filtre por otro estado): ver ListadoDeBoletas.
     *
     * @return Pagina
     */
    public function listado(string $desde, string $hasta, ?string $estado = null, ?string $cliente = null, int $pagina = 1): array
    {
        return (new ListadoDeBoletas())->pagina($desde, $hasta, $estado, $cliente, $pagina);
    }

    /**
     * TODAS las boletas que listado() mostraria con esos filtros, de a una y en el mismo orden, para exportarlas: ver ListadoDeBoletas.
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function exportar(string $desde, string $hasta, ?string $estado = null, ?string $cliente = null): Generator
    {
        return (new ListadoDeBoletas())->exportar($desde, $hasta, $estado, $cliente);
    }
}
