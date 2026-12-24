<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Las consultas de reporting que reciben un periodo (desde y hasta, en Y-m-d) y lo pasan a la
 * sentencia como :desde y :hasta, con el fetch que cada una necesita. La clase que use este trait
 * debe usar tambien Consultas, igual que Anulable.
 *
 * Una consulta con mas parametros que el periodo (el filtro de cliente de los listados, por
 * ejemplo) no entra aca: arma los suyos y usa Consultas.
 */
trait ConsultasEnRango
{
    /** Todas las filas de $sql. @return array<int, array<string, mixed>> */
    private function filasEnRango(string $sql, string $desde, string $hasta): array
    {
        return $this->filas($sql, [':desde' => $desde, ':hasta' => $hasta]);
    }

    /** La primera fila de $sql (una consulta de agregados da siempre una). @return array<string, mixed> */
    private function filaEnRango(string $sql, string $desde, string $hasta): array
    {
        return $this->fila($sql, [':desde' => $desde, ':hasta' => $hasta]) ?? [];
    }

    /** La primera columna de la primera fila de $sql, o null si no hay filas. */
    private function valorEnRango(string $sql, string $desde, string $hasta): mixed
    {
        return $this->valor($sql, [':desde' => $desde, ':hasta' => $hasta]);
    }

    /** Los totales de una consulta con las columnas mes ('YYYY-MM') y total. @return array<string, float> mes => total */
    private function totalesPorMes(string $sql, string $desde, string $hasta): array
    {
        return array_map('floatval', array_column($this->filasEnRango($sql, $desde, $hasta), 'total', 'mes'));
    }
}
