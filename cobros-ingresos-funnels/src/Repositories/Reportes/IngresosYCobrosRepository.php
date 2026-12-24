<?php

declare(strict_types=1);

namespace App\Repositories\Reportes;

use App\Repositories\Consultas;
use App\Repositories\ConsultasEnRango;

/**
 * Reporting de ingresos y cobros (boletas + pagos), consolidado a USD.
 * Separado del CRUD de BoletaRepository/PagoRepository porque responde a una
 * pregunta distinta ("como viene la plata") en vez de "leer/escribir una fila".
 *
 * Los ingresos y los cobros se convierten con la tasa que cada fila guardo al
 * crearse (tasa_a_usd, migracion 011): un mes cerrado da siempre la misma cifra,
 * aunque la tasa de la moneda cambie despues. La cartera pendiente es la unica
 * que usa la tasa de hoy (monedas.tasa_a_usd): es plata por cobrar, y vive en CarteraAbierta.
 */
final class IngresosYCobrosRepository
{
    use Consultas, ConsultasEnRango;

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

        $devoluciones = (new DevolucionesEnReportes())->totalEnRangoUsd($desde, $hasta);
        // Lo que se cobro y se devolvio entero da cero, y no el resto de la coma flotante: con 0.00000001 de base, la
        // variacion contra ese periodo salia de miles de millones por ciento.
        $cobrado = round($cobradoBruto - $devoluciones, 6);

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
        $porMes = $this->totalesPorMes(
            "SELECT to_char(p.fecha_pago, 'YYYY-MM') AS mes, SUM(p.monto * p.tasa_a_usd) AS total
             FROM pagos p
             WHERE p.fecha_pago BETWEEN :desde AND :hasta AND NOT p.anulada
             GROUP BY mes",
            $desde,
            $hasta
        );
        foreach ((new DevolucionesEnReportes())->porMesUsd($desde, $hasta) as $mes => $devuelto) {
            $porMes[$mes] = round(($porMes[$mes] ?? 0.0) - $devuelto, 6);   // un mes en cero no es un mes "en negativo"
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
