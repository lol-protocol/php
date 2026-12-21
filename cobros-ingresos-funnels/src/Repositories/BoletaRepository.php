<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Nucleo\Database;
use App\Dominio\Dinero;
use PDO;

/**
 * CRUD de boletas. Sus listados viven en ListadoDeBoletas y el reporting de ingresos en IngresosYCobrosRepository.
 */
final class BoletaRepository
{
    use Anulable;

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
    private string $tablaAnulable = 'boletas';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** Alta manual de una boleta. Devuelve el id creado. */
    public function crear(array $datos): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO boletas (cliente_id, concepto, monto, moneda_codigo, fecha_emision, fecha_vencimiento)
             VALUES (:cliente_id, :concepto, :monto, :moneda_codigo, :fecha_emision, :fecha_vencimiento)
             RETURNING id'
        );
        $stmt->execute([
            ':cliente_id' => $datos['cliente_id'],
            ':concepto' => $datos['concepto'],
            ':monto' => $datos['monto'],
            ':moneda_codigo' => $datos['moneda_codigo'],
            ':fecha_emision' => $datos['fecha_emision'],
            ':fecha_vencimiento' => $datos['fecha_vencimiento'],
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Toma el candado de la fila hasta el fin de la transaccion en curso.
     * Serializa las operaciones que validan contra el saldo de una boleta y
     * despues escriben (pagar, editar, anular): sin esto dos pagos
     * simultaneos pasaban la validacion de saldo y sobrecobraban, y un pago
     * cargado mientras se anulaba la boleta quedaba fuera de la nota de credito.
     */
    public function bloquear(int $id): void
    {
        $this->db->prepare('SELECT id FROM boletas WHERE id = :id FOR UPDATE')->execute([':id' => $id]);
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
        $stmt = $this->db->prepare(
            "SELECT b.*, c.nombre AS cliente
             FROM boletas_con_saldo b JOIN clientes c ON c.id = b.cliente_id
             WHERE b.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        $row['saldo'] = round((float) $row['saldo'], 3);
        return $row;
    }

    /** Edita concepto/monto/fechas. No se puede reasignar el cliente ni la moneda. */
    public function actualizar(int $id, array $datos): void
    {
        $stmt = $this->db->prepare(
            'UPDATE boletas SET concepto = :concepto, monto = :monto,
                fecha_emision = :fecha_emision, fecha_vencimiento = :fecha_vencimiento
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':concepto' => $datos['concepto'],
            ':monto' => $datos['monto'],
            ':fecha_emision' => $datos['fecha_emision'],
            ':fecha_vencimiento' => $datos['fecha_vencimiento'],
        ]);
    }
}
