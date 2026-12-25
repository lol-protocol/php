<?php

declare(strict_types=1);

namespace SistemaNuevo\Datos;

use SistemaNuevo\Alertas\AlmacenAlertas;

/** Métricas agregadas para el dashboard inicial, antes de elegir un usuario puntual. */
final class AlmacenKpis extends Almacen
{
    /** @return array{total_users: int, total_actions: int, total_spend_usd: float, last_action_at: ?string, active_alerts_users: int, top_action_types: list<array{type: string, count: int}>, top_countries: list<array{country: string, count: int}>} */
    public function resumen(): array
    {
        $totales = $this->ejecutar(
            'SELECT (SELECT COUNT(*) FROM usuarios) AS usuarios,
                    COUNT(*) AS acciones,
                    COALESCE(SUM(monto_usd), 0) AS gasto_usd,
                    MAX(marca_temporal) AS ultima_accion
             FROM acciones'
        )->fetch();

        $porTipo = $this->ejecutar(
            'SELECT a.tipo_clave AS clave, COUNT(*) AS cantidad
             FROM acciones a
             GROUP BY a.tipo_clave ORDER BY cantidad DESC, a.tipo_clave LIMIT 5'
        )->fetchAll();

        $porPais = $this->ejecutar(
            'SELECT u.pais_codigo AS country, COUNT(*) AS cantidad
             FROM acciones a JOIN usuarios u ON u.id = a.usuario_id
             GROUP BY u.pais_codigo ORDER BY cantidad DESC, u.pais_codigo LIMIT 5'
        )->fetchAll();

        return [
            'total_users' => (int) $totales['usuarios'],
            'total_actions' => (int) $totales['acciones'],
            'total_spend_usd' => round((float) $totales['gasto_usd'], 2),
            'last_action_at' => $totales['ultima_accion'] === null ? null : (string) $totales['ultima_accion'],
            'active_alerts_users' => (new AlmacenAlertas($this->pdo))->usuariosAfectados(new AlmacenConfiguracion($this->pdo)),
            'top_action_types' => array_values(array_map(fn ($f) => ['type' => (string) $f['clave'], 'count' => (int) $f['cantidad']], $porTipo)),
            'top_countries' => array_values(array_map(fn ($f) => ['country' => (string) $f['country'], 'count' => (int) $f['cantidad']], $porPais)),
        ];
    }
}
