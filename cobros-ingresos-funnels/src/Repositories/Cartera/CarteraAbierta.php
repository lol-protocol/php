<?php

declare(strict_types=1);

namespace App\Repositories\Cartera;

use App\Dominio\Dinero;
use App\Nucleo\Database;
use PDO;

/**
 * La cartera abierta: lo que falta cobrar de las boletas vigentes, a la tasa de hoy. Su consulta (saldosAbiertosSql) es la
 * unica definicion de "cartera": la suman por tramo de antiguedad el Dashboard y Cobros, y por cliente CobranzaRepository.
 * Separada de IngresosYCobrosRepository, que valua todo a la tasa que cada fila guardo al crearse.
 */
final class CarteraAbierta
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Los tramos de antiguedad de la cartera: etiqueta => ultimo dia de vencida
     * que incluye (null = sin tope). Es la unica lista: tramoDeAntiguedad() la
     * recorre y carteraPorAntiguedad() arma de ella el CASE de SQL, asi que las dos
     * formas de clasificar una boleta no pueden discrepar.
     */
    private const TRAMOS = ['Al día' => 0, '1-30 días' => 30, '31-60 días' => 60, '61+ días' => null];

    /**
     * La consulta de las boletas con saldo abierto, una fila cada una: boleta_id,
     * cliente_id, fecha_vencimiento, dias_vencido (hoy menos el vencimiento: cero o
     * menos es que todavia no vence) y saldo_usd (lo que falta cobrar, a la tasa de hoy). Excluye las
     * anuladas y las que deben un centavo o menos, medido en la moneda de la boleta
     * (como BoletaRepository::ESTADO_SQL y EstadoBoleta): una boleta «pagada» en el
     * listado no es deuda aqui, y una «vencida» si lo es, valga lo que valga su
     * moneda en dolares.
     *
     * Es la unica definicion de "cartera": la suman por tramo carteraPorAntiguedad()
     * (el Dashboard y Cobros) y por cliente CobranzaRepository, asi que el total de
     * una y de otra no pueden discrepar. Se usa como tabla derivada:
     * "FROM (" . saldosAbiertosSql() . ") s".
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
     * Saldo pendiente de la cartera (sin boletas anuladas), agrupado por
     * antigüedad de vencimiento. Es lo que se debe hoy, asi que se valua en USD a
     * la tasa de hoy (monedas.tasa_a_usd) y no a la que tenia cada boleta al
     * emitirse: es el unico total en USD que se mueve con la tasa.
     *
     * Se suma en SQL y responde 4 filas. Antes traia las 117 mil boletas de una
     * base mediana a PHP y las recorria en un foreach: 668 ms, 58 MB y crecia en
     * linea recta con las boletas. Lo pagado se agrega una sola vez por boleta
     * (un hash join) y no con una subconsulta por fila como hace la vista
     * boletas_con_saldo, que es lo que conviene para pocas boletas pero no para
     * todas. Un saldo de un centavo o menos no es cartera (puede ser un
     * redondeo).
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

    /**
     * Una boleta que vence hoy todavia esta al dia: es la misma regla que
     * EstadoBoleta (vencida recien cuando el vencimiento < hoy). Con "< 0" se
     * la contaba como vencida en la cartera mientras el listado la mostraba
     * pendiente.
     */
    public static function tramoDeAntiguedad(int $diasVencido): string
    {
        foreach (self::TRAMOS as $etiqueta => $hastaDia) {
            if ($hastaDia !== null && $diasVencido <= $hastaDia) {
                return $etiqueta;
            }
        }

        return (string) array_key_last(self::TRAMOS);   // el ultimo tramo no tiene tope
    }

    /**
     * El CASE de SQL que da el indice del tramo (0, 1, 2...) de una cantidad de
     * dias vencida, armado de TRAMOS. $dias es siempre una expresion fija del
     * codigo, nunca entrada de usuario.
     */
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
