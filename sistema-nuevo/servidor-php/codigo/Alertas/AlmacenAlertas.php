<?php

declare(strict_types=1);

namespace SistemaNuevo\Alertas;

use PDO;
use SistemaNuevo\Datos\AlmacenConfiguracion;
/**
 * Las dos reglas de alerta, en un solo lugar: el panel de alertas arma el "top" de cada una y el KPI del
 * dashboard (AlmacenKpis) solo cuenta usuarios afectados, ambos con las mismas definiciones (alertas/Regla*.php).
 */
final class AlmacenAlertas
{
    /** Los tipos de alerta: el mismo id en la configuración, en /api/alerts y en la interfaz (interfaz/js/alertas.js). */
    public const TIPOS = ['ip_pais', 'cambio_pais'];

    private readonly ReglaIpFueraDelPais $ipFueraDelPais;
    private readonly ReglaCambioDePais $cambioDePais;

    public function __construct(PDO $pdo)
    {
        $this->ipFueraDelPais = new ReglaIpFueraDelPais($pdo);
        $this->cambioDePais = new ReglaCambioDePais($pdo);
    }

    /**
     * El panel de alertas: cada tipo habilitado, con la sensibilidad configurada.
     *
     * @return array<string, array{total_events: int, total_users_affected: int, top: list<array<string,mixed>>}>
     */
    public function activas(AlmacenConfiguracion $config): array
    {
        $umbral = $config->obtenerUmbral();

        return array_map(static fn (ReglaDeAlerta $regla) => $regla->alerta($umbral), $this->habilitadas($config));
    }

    /**
     * Usuarios afectados por cada tipo habilitado, sumados y sin armar el top. No deduplica entre tipos (un usuario con
     * las dos anomalías cuenta dos veces): alcanza para un KPI de pantalla, no para un total exacto.
     */
    public function usuariosAfectados(AlmacenConfiguracion $config): int
    {
        $umbral = $config->obtenerUmbral();

        return array_sum(array_map(static fn (ReglaDeAlerta $regla) => $regla->resumen($umbral)['usuarios'], $this->habilitadas($config)));
    }

    /** @return array<string, ReglaDeAlerta> las reglas habilitadas, por tipo */
    private function habilitadas(AlmacenConfiguracion $config): array
    {
        $reglas = array_combine(self::TIPOS, [$this->ipFueraDelPais, $this->cambioDePais]);

        return array_filter($reglas, $config->esAlertaHabilitada(...), ARRAY_FILTER_USE_KEY);
    }

    /** La misma regla que ipMismatches(), para una acción ya leída (la tarjeta del timeline marca ip_mismatch). */
    public static function esIpFueraDelPais(?string $paisDeLaIp, string $paisDelUsuario): bool
    {
        return ReglaIpFueraDelPais::aplica($paisDeLaIp, $paisDelUsuario);
    }

    /** @return array{total_events: int, total_users_affected: int, top: list<array<string,mixed>>} */
    public function ipMismatches(): array
    {
        return $this->ipFueraDelPais->alerta();
    }

    /**
     * @param int $umbral Sensibilidad 0-100: más alto = ventana de tiempo más amplia cuenta como "cambio imposible".
     * @return array{total_events: int, total_users_affected: int, top: list<array<string,mixed>>}
     */
    public function cambiosPaisImposibles(int $umbral = 50): array
    {
        return $this->cambioDePais->alerta($umbral);
    }

    /**
     * Usuarios distintos con alguna IP fuera de su país, sin armar el top.
     *
     * @deprecated desde el 25-dic-2026: el KPI usa usuariosAfectados(), que ya mira qué tipos están habilitados.
     */
    public function usuariosConIpFueraDelPais(): int
    {
        return $this->ipFueraDelPais->resumen()['usuarios'];
    }

    /**
     * Usuarios distintos con algún cambio de país imposible con esa sensibilidad, sin armar el top.
     *
     * @deprecated desde el 25-dic-2026: el KPI usa usuariosAfectados(), que ya mira qué tipos están habilitados.
     */
    public function usuariosConCambioPaisImposible(int $umbral): int
    {
        return $this->cambioDePais->resumen($umbral)['usuarios'];
    }
}
