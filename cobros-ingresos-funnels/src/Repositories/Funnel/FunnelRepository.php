<?php

declare(strict_types=1);

namespace App\Repositories\Funnel;

use App\Repositories\ConsultasEnRango;
use App\Nucleo\Database;
use PDO;

final class FunnelRepository
{
    use ConsultasEnRango;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** Conteo de usuarios en cada etapa del funnel dentro del rango de fecha_visita. */
    public function resumenEtapas(string $desde, string $hasta): array
    {
        $fila = $this->filaEnRango(
            'SELECT ' . ConversionPorDimension::ETAPAS_SQL . '
             FROM usuarios_funnel
             WHERE fecha_visita BETWEEN :desde AND :hasta',
            $desde,
            $hasta
        );

        return [
            'visitantes' => (int) $fila['visitantes'],
            'registrados' => (int) $fila['registrados'],
            'leads' => (int) $fila['leads'],
            'clientes' => (int) $fila['clientes'],
        ];
    }

    /**
     * Cuantos clientes no tienen recorrido en el funnel (se cargaron directo, o antes de que existiera): no estan en
     * ninguna cohorte de visitas y no entran en los ingresos por canal.
     */
    public function clientesSinRecorrido(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM clientes c WHERE NOT EXISTS (SELECT 1 FROM usuarios_funnel uf WHERE uf.cliente_id = c.id)'
        )->fetchColumn();
    }

    /** Dias promedio de la primera visita a la conversion, de los usuarios cuya visita cae en el periodo. */
    public function tiempoPromedioConversionDias(string $desde, string $hasta): float
    {
        $valor = $this->valorEnRango(
            'SELECT AVG(fecha_conversion - fecha_visita)
             FROM usuarios_funnel
             WHERE fecha_conversion IS NOT NULL AND fecha_visita BETWEEN :desde AND :hasta',
            $desde,
            $hasta
        );

        return $valor !== null ? round((float) $valor, 1) : 0.0;
    }

    /** Visitantes y conversiones por mes, para la tendencia del funnel. */
    public function serieMensual(string $desde, string $hasta): array
    {
        return $this->filasEnRango(
            "SELECT to_char(fecha_visita, 'YYYY-MM') AS mes,
                    COUNT(*) AS visitantes,
                    COUNT(fecha_conversion) AS clientes
             FROM usuarios_funnel
             WHERE fecha_visita BETWEEN :desde AND :hasta
             GROUP BY mes ORDER BY mes",
            $desde,
            $hasta
        );
    }

    /**
     * Ingresos, clientes y LTV por canal de adquisicion: ver IngresosPorCanal, que lo calcula.
     *
     * @return array{filas: list<array{etiqueta: ?string, visitantes: int, clientes: int, con_cliente: int, cobrado_usd: float, ltv_usd: ?float, por_visitante_usd: ?float}>, total: array{etiqueta: ?string, visitantes: int, clientes: int, con_cliente: int, cobrado_usd: float, ltv_usd: ?float, por_visitante_usd: ?float}}
     */
    public function ingresosPorCanal(string $desde, string $hasta): array
    {
        return (new IngresosPorCanal())->entre($desde, $hasta);
    }

    /**
     * Cohortes por mes de primera visita: ver CohortesDeConversion, que las calcula.
     *
     * @return array<int, array<string, mixed>>
     */
    public function cohortes(string $desde, string $hasta): array
    {
        return (new CohortesDeConversion())->entre($desde, $hasta);
    }

    /** El recorrido de funnel de un cliente puntual, si entro por ahi (null si es un cliente legacy). */
    public function viajeDeCliente(int $clienteId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM usuarios_funnel WHERE cliente_id = :id');
        $stmt->execute([':id' => $clienteId]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }
}
