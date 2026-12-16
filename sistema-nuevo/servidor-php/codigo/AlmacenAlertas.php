<?php

declare(strict_types=1);

require_once __DIR__ . '/alertas/ReglaIpFueraDelPais.php';
require_once __DIR__ . '/alertas/ReglaCambioDePais.php';

/**
 * Las dos reglas de alerta, en un solo lugar: el panel de alertas arma el "top" de cada una y el KPI del
 * dashboard (AlmacenKpis) solo cuenta usuarios afectados, ambos con las mismas definiciones (alertas/Regla*.php).
 */
final class AlmacenAlertas
{
    private readonly ReglaIpFueraDelPais $ipFueraDelPais;
    private readonly ReglaCambioDePais $cambioDePais;

    public function __construct(PDO $pdo)
    {
        $this->ipFueraDelPais = new ReglaIpFueraDelPais($pdo);
        $this->cambioDePais = new ReglaCambioDePais($pdo);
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

    /** Usuarios distintos con alguna IP fuera de su país, sin armar el top (lo usa el KPI del dashboard). */
    public function usuariosConIpFueraDelPais(): int
    {
        return $this->ipFueraDelPais->resumen()['usuarios'];
    }

    /** Usuarios distintos con algún cambio de país imposible con esa sensibilidad, sin armar el top (KPI). */
    public function usuariosConCambioPaisImposible(int $umbral): int
    {
        return $this->cambioDePais->resumen($umbral)['usuarios'];
    }
}
