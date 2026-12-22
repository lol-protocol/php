<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Nucleo\Database;
use PDO;

/**
 * Lo que las notas de credito aportan a los reportes: cuanto falta devolver (el Dashboard y la pantalla de
 * notas) y cuanto se devolvio por rango y por mes, para netear los cobros del periodo. Solo lee; las notas
 * las emite y las marca devueltas NotaCreditoRepository.
 */
final class DevolucionesEnReportes
{
    use ConsultasEnRango;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Cuanta plata falta devolverle a los clientes: la cantidad de notas
     * pendientes y su total en USD. Se valua a la tasa de hoy, igual que la cartera
     * pendiente: es plata por pagar hoy en moneda extranjera, no un dato historico.
     * Por eso no usa la tasa grabada en la nota (esa sirve para anular el cobro
     * original en los reportes, ver crear()).
     *
     * @return array{cantidad: int, total_usd: float}
     */
    public function pendientes(): array
    {
        $fila = $this->db->query(
            'SELECT COUNT(*) AS cantidad, COALESCE(SUM(n.monto * m.tasa_a_usd), 0) AS total_usd
             FROM notas_credito n JOIN monedas m ON m.codigo = n.moneda_codigo
             WHERE n.fecha_devolucion IS NULL'
        )->fetch();

        return ['cantidad' => (int) $fila['cantidad'], 'total_usd' => (float) $fila['total_usd']];
    }

    /** Total devuelto en el rango, en USD a la tasa de cada nota (para netear los cobros del periodo). */
    public function totalEnRangoUsd(string $desde, string $hasta): float
    {
        return (float) $this->valorEnRango(
            'SELECT COALESCE(SUM(n.monto * n.tasa_a_usd), 0)
             FROM notas_credito n
             WHERE n.fecha BETWEEN :desde AND :hasta',
            $desde,
            $hasta
        );
    }

    /** Total devuelto por mes en el rango, en USD a la tasa de cada nota. @return array<string, float> mes => total */
    public function porMesUsd(string $desde, string $hasta): array
    {
        $filas = $this->filasEnRango(
            "SELECT to_char(n.fecha, 'YYYY-MM') AS mes, SUM(n.monto * n.tasa_a_usd) AS total
             FROM notas_credito n
             WHERE n.fecha BETWEEN :desde AND :hasta
             GROUP BY mes",
            $desde,
            $hasta
        );

        $porMes = [];
        foreach ($filas as $fila) {
            $porMes[$fila['mes']] = (float) $fila['total'];
        }
        return $porMes;
    }
}
