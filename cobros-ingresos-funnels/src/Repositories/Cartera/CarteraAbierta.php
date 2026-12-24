<?php

declare(strict_types=1);

namespace App\Repositories\Cartera;

use App\Repositories\Consultas;
use App\Dominio\Dinero;
use PDO;

/** La cartera abierta: lo que falta cobrar de las boletas vigentes, a la tasa de hoy. Su unica definicion esta en saldosAbiertosSql(). Ver docs/CARTERA-ABIERTA.md. */
final class CarteraAbierta
{
    use Consultas;

    /** Los tramos de antiguedad: etiqueta => ultimo dia de vencida que incluye (null = sin tope). La unica lista. */
    private const TRAMOS = ['Al día' => 0, '1-30 días' => 30, '31-60 días' => 60, '61+ días' => null];

    /**
     * La consulta de las boletas con saldo abierto (boleta_id, cliente_id, fecha_vencimiento, dias_vencido, saldo_usd), a la tasa de hoy.
     * Es la unica definicion de "cartera"; se usa como tabla derivada. El porque: docs/CARTERA-ABIERTA.md.
     */
    public static function saldosAbiertosSql(): string
    {
        return 'SELECT x.boleta_id, x.cliente_id, x.fecha_vencimiento, x.dias_vencido, x.saldo_usd
                FROM (
                    SELECT b.id AS boleta_id, b.cliente_id, b.fecha_vencimiento,
                           (CURRENT_DATE - b.fecha_vencimiento) AS dias_vencido,
                           (b.monto - COALESCE(p.pagado, 0)) AS saldo,
                           (b.monto - COALESCE(p.pagado, 0)) * m.tasa_a_usd AS saldo_usd
                    FROM boletas b
                    JOIN monedas m ON m.codigo = b.moneda_codigo
                    LEFT JOIN (SELECT boleta_id, SUM(monto) AS pagado
                               FROM pagos WHERE NOT anulada AND boleta_id IS NOT NULL
                               GROUP BY boleta_id) p ON p.boleta_id = b.id
                    WHERE NOT b.anulada
                ) x
                WHERE round(x.saldo, 3) > ' . Dinero::UN_CENTAVO;
    }

    /**
     * El saldo pendiente por tramo de antiguedad, en USD a la tasa de hoy, sumado en SQL. Detalle y medidas: docs/CARTERA-ABIERTA.md.
     *
     * @return array<string, float> etiqueta del tramo => saldo en USD, en el orden de TRAMOS
     */
    public function carteraPorAntiguedad(): array
    {
        $filas = $this->db->query(
            'SELECT ' . self::tramoSql('s.dias_vencido') . ' AS tramo, SUM(s.saldo_usd) AS total
             FROM (' . self::saldosAbiertosSql() . ') s
             GROUP BY 1'
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $etiquetas = array_keys(self::TRAMOS);
        $buckets = array_fill_keys($etiquetas, 0.0);
        foreach ($filas as $tramo => $total) {
            $buckets[$etiquetas[(int) $tramo]] = (float) $total;
        }

        return $buckets;
    }

    /** El tramo de una cantidad de dias vencida; una boleta que vence hoy todavia esta al dia. */
    public static function tramoDeAntiguedad(int $diasVencido): string
    {
        foreach (self::TRAMOS as $etiqueta => $hastaDia) {
            if ($hastaDia !== null && $diasVencido <= $hastaDia) {
                return $etiqueta;
            }
        }

        return (string) array_key_last(self::TRAMOS);   // el ultimo tramo no tiene tope
    }

    /** El CASE de SQL con el indice del tramo; $dias es siempre una expresion fija del codigo, nunca entrada de usuario. */
    private static function tramoSql(string $dias): string
    {
        $casos = '';
        $indice = 0;
        foreach (self::TRAMOS as $hastaDia) {
            if ($hastaDia === null) {
                break;
            }
            $casos .= " WHEN {$dias} <= {$hastaDia} THEN {$indice}";
            $indice++;
        }

        return "CASE{$casos} ELSE {$indice} END";
    }
}
