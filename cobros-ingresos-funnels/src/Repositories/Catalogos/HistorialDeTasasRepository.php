<?php

declare(strict_types=1);

namespace App\Repositories\Catalogos;

use App\Repositories\Consultas;
use App\Vista\Paginacion;
use Generator;
use PDO;

/**
 * El historial de las tasas de cambio: lo llena un trigger sobre monedas, aqui solo se lee. Ver docs/HISTORIAL-DE-TASAS.md.
 *
 * @phpstan-import-type Pagina from Paginacion
 */
final class HistorialDeTasasRepository
{
    use Consultas;

    /** Con cuantos dias de diferencia se compara la tasa actual en el resumen. */
    public const DIAS_DEL_RESUMEN = 30;

    /** @return array<string, string> codigo => "CODIGO — Nombre", sin el dolar (la base) */
    public function monedas(): array
    {
        $opciones = [];
        foreach ($this->db->query("SELECT codigo, nombre FROM monedas WHERE codigo <> 'USD' ORDER BY codigo")->fetchAll() as $fila) {
            $opciones[(string) $fila['codigo']] = $fila['codigo'] . ' — ' . $fila['nombre'];
        }

        return $opciones;
    }

    /**
     * Por moneda, su tasa de hoy y la de DIAS_DEL_RESUMEN dias antes de su ultima cotizacion (null si no hay con que comparar). docs/HISTORIAL-DE-TASAS.md.
     * @return list<array{codigo: string, nombre: string, tasa_a_usd: string, cotizada_en: ?string, tasa_antes: ?string}>
     */
    public function resumen(): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.codigo, m.nombre, m.tasa_a_usd, m.tasa_actualizada_en AS cotizada_en, h.tasa_a_usd AS tasa_antes
             FROM monedas m
             LEFT JOIN LATERAL (
                 SELECT x.tasa_a_usd
                 FROM historial_de_tasas x
                 WHERE x.moneda_codigo = m.codigo
                   AND x.cotizada_en <= m.tasa_actualizada_en - make_interval(days => :dias)
                 ORDER BY x.cotizada_en DESC, x.id DESC
                 LIMIT 1
             ) h ON true
             WHERE m.codigo <> 'USD'
             ORDER BY m.codigo"
        );
        $stmt->bindValue(':dias', self::DIAS_DEL_RESUMEN, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<array{codigo: string, nombre: string, tasa_a_usd: string, cotizada_en: ?string, tasa_antes: ?string}> */
        return $stmt->fetchAll();
    }

    /**
     * Una pagina del historial de una moneda, de la mas reciente a la mas antigua. docs/HISTORIAL-DE-TASAS.md.
     * @return Pagina las filas traen id, tasa_a_usd, cotizada_en, fuente, registrada_en y tasa_anterior
     */
    public function deLaMoneda(string $codigo, int $pagina): array
    {
        return Paginacion::consultar($this->db, ...self::consultaDelHistorial($codigo), pagina: $pagina);
    }

    /** @return Generator<int, array<string, mixed>> todas las filas de la moneda, en el orden de deLaMoneda(), de a una (el CSV) */
    public function exportarHistorial(string $codigo): Generator
    {
        $consulta = self::consultaDelHistorial($codigo);
        unset($consulta['desdeDelConteo']);

        return Paginacion::recorrer($this->db, ...$consulta);
    }

    /** @return array{columnas: string, desde: string, orden: string, params: array<string, string>, desdeDelConteo: string} una sola para la pantalla y el CSV */
    private static function consultaDelHistorial(string $codigo): array
    {
        return [
            'columnas' => 'h.id, h.tasa_a_usd, h.cotizada_en, h.fuente, h.registrada_en, h.tasa_anterior',
            'desde' => '(SELECT x.*,
                                CASE WHEN x.cotizada_en IS NOT NULL AND LAG(x.cotizada_en) OVER w IS NOT NULL
                                     THEN LAG(x.tasa_a_usd) OVER w END AS tasa_anterior
                         FROM historial_de_tasas x
                         WHERE x.moneda_codigo = :moneda
                         WINDOW w AS (ORDER BY x.id)) h',
            'orden' => 'h.id DESC',
            'params' => [':moneda' => $codigo],
            'desdeDelConteo' => 'historial_de_tasas WHERE moneda_codigo = :moneda',
        ];
    }
}
