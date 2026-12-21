<?php

declare(strict_types=1);

namespace App\Tasas;

use App\Nucleo\Database;
use PDO;

/**
 * La tasa que propone la fuente para una moneda (ver ActualizadorDeTasas): si cabe en la columna y como se compara con la
 * que ya hay. La fuente da unidades de la moneda por 1 USD; la base guarda cuanto vale 1 unidad en USD: es la inversa.
 */
final class TasaPropuesta
{
    /** Lo que entra en monedas.tasa_a_usd, NUMERIC(18, 8): de un cienmillonesimo a mil millones, sin llegar. */
    private const TASA_MINIMA = 1e-8;
    private const TASA_MAXIMA = 1e9;

    private \PDOStatement $decidir;

    public function __construct()
    {
        $this->decidir = Database::connection()->prepare(
            "SELECT tasa_a_usd AS anterior,
                    tasa_actualizada_en IS NULL AS era_de_ejemplo,
                    round(1::numeric / :unidades::numeric, 8) AS propuesta,
                    CASE WHEN tasa_actualizada_en IS NULL OR tasa_a_usd = 0 THEN true
                         ELSE abs(round(1::numeric / :unidades_2::numeric, 8) / tasa_a_usd - 1) <= :maximo::numeric
                    END AS acepta
             FROM monedas
             WHERE codigo = :codigo"
        );
    }

    /** Si la tasa en USD (la inversa de las unidades por USD) entra en la columna de la base. */
    public static function entraEnLaBase(string $unidades): bool
    {
        $enUsd = 1.0 / (float) $unidades;

        return $enUsd >= self::TASA_MINIMA && $enUsd < self::TASA_MAXIMA;
    }

    /**
     * @return array{anterior: string, era_de_ejemplo: bool, propuesta: string, acepta: bool} acepta: no salta mas de
     *         ActualizadorDeTasas::CAMBIO_MAXIMO (o la anterior era de ejemplo)
     */
    public function compararConLaActual(string $codigo, string $unidades): array
    {
        $this->decidir->execute([':unidades' => $unidades, ':unidades_2' => $unidades, ':maximo' => (string) ActualizadorDeTasas::CAMBIO_MAXIMO, ':codigo' => $codigo]);
        /** @var array{anterior: string, era_de_ejemplo: bool, propuesta: string, acepta: bool} $fila */
        $fila = $this->decidir->fetch();

        return $fila;
    }
}
