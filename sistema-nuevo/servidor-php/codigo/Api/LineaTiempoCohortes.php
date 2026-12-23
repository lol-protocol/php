<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

use SistemaNuevo\Alertas\AlmacenAlertas;
use SistemaNuevo\Estadisticas\ClienteEstadisticas;
use SistemaNuevo\Estadisticas\Universo;

/**
 * Comparación de cada acción de una página contra el universo elegido (cohorte, deltas e IP fuera del país).
 */
final class LineaTiempoCohortes
{
    /**
     * Le agrega a cada acción de una página su "guía": comparación contra el universo elegido.
     *
     * @param list<array<string,mixed>> $acciones las de la página, ya saneadas (esquema canónico)
     * @param bool $comparar false: no se llama al servicio de estadísticas y ninguna acción lleva cohorte ni deltas
     * @return array{timeline: list<array<string,mixed>>, stats_service_available: bool} timeline: las mismas acciones, con cohort,
     *         duration_delta_pct, amount_delta_pct e ip_mismatch; stats_service_available: false si el servicio no respondió para algún tipo
     */
    public static function armar(array $acciones, string $userCountry, Universo $universo, bool $comparar = true): array
    {
        // Un solo lote en paralelo por los tipos distintos de la página, en vez de una llamada secuencial por tipo (ver
        // ClienteEstadisticas::statsVarios()). Con la comparación apagada (interruptor gen.backoffice:comparacion) no se
        // llama al servicio: sin cohorte, los deltas quedan en null, que la interfaz ya muestra como «sin comparación».
        $tipos = array_values(array_unique(array_column($acciones, 'type')));
        $statsCache = $comparar ? (new ClienteEstadisticas())->statsVarios($tipos, $universo) : [];

        $timeline = [];
        foreach ($acciones as $action) {
            $cohort = $statsCache[$action['type']] ?? null;

            // amount_local/currency/comment/endpoint/http_status/file_size_kb/path/ip*
            // ya vienen en $action (esquema canónico saneado); se pasan tal cual.
            $timeline[] = $action + [
                'cohort' => $cohort,
                'duration_delta_pct' => Alcance::deltaPct($action['duration_ms'], $cohort['avg_duration_ms'] ?? null),
                'amount_delta_pct' => $action['amount_usd'] === null
                    ? null
                    : Alcance::deltaPct($action['amount_usd'], $cohort['avg_amount_usd'] ?? null),
                // La IP no siempre coincide con el país declarado del usuario (VPN/proxy/viaje).
                'ip_mismatch' => AlmacenAlertas::esIpFueraDelPais($action['ip_country'], $userCountry),
            ];
        }

        return [
            'timeline' => $timeline,
            'stats_service_available' => $statsCache === [] || !in_array(null, $statsCache, true),
        ];
    }
}
