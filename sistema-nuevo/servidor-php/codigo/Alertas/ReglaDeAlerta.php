<?php

declare(strict_types=1);

namespace SistemaNuevo\Alertas;

use SistemaNuevo\Datos\Almacen;

/**
 * Lo que comparten las reglas de alerta: cada una arma su panel (alerta) y cuenta sus eventos y usuarios (resumen) con
 * la misma sensibilidad. Una regla a la que la sensibilidad no le cambia nada (la de la IP) la recibe y no la usa: así
 * AlmacenAlertas las trata a todas igual.
 */
abstract class ReglaDeAlerta extends Almacen
{
    /**
     * @param int $umbral Sensibilidad 0-100
     * @return array{total_events: int, total_users_affected: int, top: list<array<string,mixed>>}
     */
    abstract public function alerta(int $umbral): array;

    /**
     * @param int $umbral Sensibilidad 0-100
     * @return array{total:int, usuarios:int} cuántos eventos hay, y de cuántos usuarios distintos
     */
    abstract public function resumen(int $umbral): array;

    /**
     * Los dos totales de una consulta que devuelve una fila con «total» y «usuarios».
     *
     * @param array<string,mixed> $parametros
     * @return array{total:int, usuarios:int}
     */
    protected function contar(string $sql, array $parametros = []): array
    {
        $fila = $this->fila($sql, $parametros);

        return ['total' => (int) ($fila['total'] ?? 0), 'usuarios' => (int) ($fila['usuarios'] ?? 0)];
    }
}
