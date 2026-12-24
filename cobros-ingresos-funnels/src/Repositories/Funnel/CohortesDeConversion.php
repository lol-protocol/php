<?php

declare(strict_types=1);

namespace App\Repositories\Funnel;

use App\Repositories\ConsultasEnRango;
use App\Nucleo\Database;
use PDO;

/** Las cohortes de conversion del funnel: cuantos visitantes de cada mes terminaron siendo clientes en 0, 1, 2 y 3 meses. */
final class CohortesDeConversion
{
    use ConsultasEnRango;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Cohortes por mes de primera visita: cuantos de cada cohorte convirtieron
     * a cliente dentro de 0, 1, 2 o 3 meses desde su fecha_visita (acumulado).
     *
     * Ademas de m0..m3 cada fila trae meses_cerrados: cuantos meses hay entre su mes y el actual
     * (0 si es el mes en curso). La columna mN es definitiva solo si meses_cerrados > N (la ventana de N meses
     * despues de su mes ya termino): una cohorte reciente muestra porcentajes bajos porque su ventana sigue abierta.
     */
    public function entre(string $desde, string $hasta): array
    {
        return $this->filasEnRango(
            "WITH datos AS (
                SELECT to_char(fecha_visita, 'YYYY-MM') AS cohorte,
                       CASE WHEN fecha_conversion IS NULL THEN NULL
                            ELSE (EXTRACT(YEAR FROM fecha_conversion)::int * 12 + EXTRACT(MONTH FROM fecha_conversion)::int)
                               - (EXTRACT(YEAR FROM fecha_visita)::int * 12 + EXTRACT(MONTH FROM fecha_visita)::int)
                       END AS offset_meses
                FROM usuarios_funnel
                WHERE fecha_visita BETWEEN :desde AND :hasta
             )
             SELECT cohorte,
                    (EXTRACT(YEAR FROM CURRENT_DATE)::int * 12 + EXTRACT(MONTH FROM CURRENT_DATE)::int)
                      - (substr(cohorte, 1, 4)::int * 12 + substr(cohorte, 6, 2)::int) AS meses_cerrados,
                    COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE offset_meses IS NOT NULL AND offset_meses <= 0) AS m0,
                    COUNT(*) FILTER (WHERE offset_meses IS NOT NULL AND offset_meses <= 1) AS m1,
                    COUNT(*) FILTER (WHERE offset_meses IS NOT NULL AND offset_meses <= 2) AS m2,
                    COUNT(*) FILTER (WHERE offset_meses IS NOT NULL AND offset_meses <= 3) AS m3
             FROM datos
             GROUP BY cohorte
             ORDER BY cohorte",
            $desde,
            $hasta
        );
    }
}
