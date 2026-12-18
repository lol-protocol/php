<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Nucleo\Database;
use App\Dominio\Dinero;
use PDO;

/**
 * Reporting de ingresos y cobros (boletas + pagos), consolidado a USD.
 * Separado del CRUD de BoletaRepository/PagoRepository porque responde a una
 * pregunta distinta ("como viene la plata") en vez de "leer/escribir una fila".
 *
 * Los ingresos y los cobros se convierten con la tasa que cada fila guardo al
 * crearse (tasa_a_usd, migracion 011): un mes cerrado da siempre la misma cifra,
 * aunque la tasa de la moneda cambie despues. La cartera pendiente es la unica
 * que usa la tasa de hoy (monedas.tasa_a_usd): es plata por cobrar, y se valua a
 * lo que vale hoy.
 */
final class IngresosYCobrosRepository
{
    use ConsultasEnRango;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * KPIs del periodo (consolidados a USD a la tasa de cada dia, sin
     * boletas/pagos anulados): emitido vs cobrado en el rango dado. "cobrado" va neto de las notas
     * de credito del periodo: si se anulo una boleta que ya estaba cobrada,
     * esa plata se devuelve y no puede seguir contando como ingreso.
     */
    public function kpis(string $desde, string $hasta): array
    {
        $facturado = (float) $this->valorEnRango(
            "SELECT COALESCE(SUM(b.monto * b.tasa_a_usd), 0)
             FROM boletas b
             WHERE b.fecha_emision BETWEEN :desde AND :hasta AND NOT b.anulada",
            $desde,
            $hasta
        );
        $cobradoBruto = (float) $this->valorEnRango(
            "SELECT COALESCE(SUM(p.monto * p.tasa_a_usd), 0)
             FROM pagos p
             WHERE p.fecha_pago BETWEEN :desde AND :hasta AND NOT p.anulada",
            $desde,
            $hasta
        );

        $devoluciones = (new NotaCreditoRepository())->totalEnRangoUsd($desde, $hasta);
        $cobrado = $cobradoBruto - $devoluciones;

        return [
            'facturado' => $facturado,
            'cobrado' => $cobrado,
            'cobrado_bruto' => $cobradoBruto,
            'devoluciones' => $devoluciones,
            'tasa_cobranza' => $facturado > 0 ? $cobrado / $facturado : 0.0,
        ];
    }

    /** Ingresos devengados (boletas emitidas, sin anular), en USD a la tasa del dia de cada boleta, agrupados por mes de emision. */
    public function ingresosPorMes(string $desde, string $hasta): array
    {
        return $this->filasEnRango(
            "SELECT to_char(b.fecha_emision, 'YYYY-MM') AS mes, SUM(b.monto * b.tasa_a_usd) AS total
             FROM boletas b
             WHERE b.fecha_emision BETWEEN :desde AND :hasta AND NOT b.anulada
             GROUP BY mes ORDER BY mes",
            $desde,
            $hasta
        );
    }

    /** La consulta de las boletas con saldo abierto (la unica definicion de «cartera»): ver CarteraAbierta. */
    public static function saldosAbiertosSql(): string
    {
        return CarteraAbierta::saldosAbiertosSql();
    }

    /**
     * Saldo pendiente de la cartera por antiguedad de vencimiento, en USD a la tasa de hoy: ver CarteraAbierta.
     *
     * @return array<string, float> etiqueta del tramo => saldo en USD
     */
    public function carteraPorAntiguedad(): array
    {
        return (new CarteraAbierta())->porAntiguedad();
    }

    /** El tramo de antiguedad de una boleta con $diasVencido dias de vencida: ver CarteraAbierta. */
    public static function tramoDeAntiguedad(int $diasVencido): string
    {
        return CarteraAbierta::tramoDeAntiguedad($diasVencido);
    }

    /**
     * Cobros por mes (sin pagos anulados y netos de devoluciones), en USD a
     * la tasa del dia de cada pago y de cada nota de credito.
     *
     * Se fusionan los meses de las dos fuentes, no solo los que tienen
     * pagos: un mes que solo tuvo devoluciones tambien es un mes con
     * movimiento, y si se lo salteara el grafico no cerraria con el KPI de
     * cobrado (que si las cuenta). Por eso un mes puede dar negativo.
     */
    public function cobrosPorMes(string $desde, string $hasta): array
    {
        $filas = $this->filasEnRango(
            "SELECT to_char(p.fecha_pago, 'YYYY-MM') AS mes, SUM(p.monto * p.tasa_a_usd) AS total
             FROM pagos p
             WHERE p.fecha_pago BETWEEN :desde AND :hasta AND NOT p.anulada
             GROUP BY mes",
            $desde,
            $hasta
        );

        $porMes = [];
        foreach ($filas as $fila) {
            $porMes[$fila['mes']] = (float) $fila['total'];
        }
        foreach ((new NotaCreditoRepository())->porMesUsd($desde, $hasta) as $mes => $devuelto) {
            $porMes[$mes] = ($porMes[$mes] ?? 0.0) - $devuelto;
        }
        ksort($porMes);

        $filas = [];
        foreach ($porMes as $mes => $total) {
            $filas[] = ['mes' => $mes, 'total' => $total];
        }

        return $filas;
    }

    /** Total por metodo de pago (sin anulados), en USD a la tasa del dia de cada pago. */
    public function porMetodo(string $desde, string $hasta): array
    {
        return $this->filasEnRango(
            "SELECT p.metodo, SUM(p.monto * p.tasa_a_usd) AS total, COUNT(*) AS cantidad
             FROM pagos p
             WHERE p.fecha_pago BETWEEN :desde AND :hasta AND NOT p.anulada
             GROUP BY p.metodo ORDER BY total DESC",
            $desde,
            $hasta
        );
    }
}
