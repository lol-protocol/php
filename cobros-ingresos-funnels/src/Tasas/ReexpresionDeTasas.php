<?php

declare(strict_types=1);

namespace App\Tasas;

use App\Nucleo\Database;
use PDO;

/**
 * La unica vez que una actualizacion de tasas toca lo ya grabado: la primera carga real de una moneda. Las boletas,
 * los pagos y las notas de credito guardan la tasa de su dia (migracion 011) y un mes cerrado no se mueve; pero las
 * filas que se grabaron con la tasa de ejemplo, que nunca fue una cotizacion de nadie, se vuelven a expresar con la
 * primera tasa real. Es lo mejor que se puede hacer sin un historial de cotizaciones.
 */
final class ReexpresionDeTasas
{
    /** El conteo vacio de una moneda: sus claves son las tablas que guardan la tasa de su dia. Nombres fijos, nunca entrada de usuario. */
    public const SIN_FILAS = ['boletas' => 0, 'pagos' => 0, 'notas_credito' => 0];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Segunda vuelta, ya CONFIRMADA la tasa real: una fila que se estaba guardando mientras tanto tomo la de ejemplo y no se veia.
     * Espera a quienes escriben ahora en cada tabla (las que empiecen despues ya graban la real) y vuelve a expresar. Cada espera va
     * en su propia transaccion, sin nada tomado: bloquear las tablas dentro de la carga se cruzaba con un pago a medio guardar
     * (tiene su boleta tomada y espera la tabla de pagos) y PostgreSQL abortaba a uno de los dos.
     *
     * @param array<string, array{anterior: string, nueva: string}> $primeras
     * @param array<string, array{boletas: int, pagos: int, notas_credito: int}> $contadas lo de la primera vuelta
     * @return array<string, array{boletas: int, pagos: int, notas_credito: int}> las dos vueltas sumadas
     */
    public function repasar(array $primeras, array $contadas): array
    {
        if ($primeras === []) {
            return $contadas;
        }
        foreach (array_keys(self::SIN_FILAS) as $tabla) {
            Database::transaccion(fn () => $this->db->exec("LOCK TABLE {$tabla} IN SHARE MODE"));
        }

        foreach ($this->ejecutar($primeras, false) as $moneda => $filas) {
            $contadas[$moneda] ??= self::SIN_FILAS;
            foreach ($filas as $tabla => $cantidad) {
                $contadas[$moneda][$tabla] += $cantidad;
            }
        }
        ksort($contadas);

        return $contadas;
    }

    /**
     * Vuelve a expresar con la tasa real las filas que se grabaron con la de ejemplo
     * de cada moneda de $primeras: las que tienen exactamente esa tasa anterior. Una
     * sola consulta por tabla, no una por moneda. Con $simular solo las cuenta.
     *
     * @param array<string, array{anterior: string, nueva: string}> $primeras codigo de moneda => tasa de ejemplo y tasa real
     * @return array<string, array{boletas: int, pagos: int, notas_credito: int}> por moneda, solo las que tenian filas
     */
    public function ejecutar(array $primeras, bool $simular): array
    {
        if ($primeras === []) {
            return [];
        }

        // Los codigos salen del catalogo (tres letras) y las tasas de la base (numeros): el literal del array es seguro.
        $codigos = '{' . implode(',', array_keys($primeras)) . '}';
        $anteriores = '{' . implode(',', array_column($primeras, 'anterior')) . '}';
        $nuevas = '{' . implode(',', array_column($primeras, 'nueva')) . '}';
        $cambios = 'unnest(:codigos::char(3)[], :anteriores::numeric[], :nuevas::numeric[]) AS r(codigo, anterior, nueva)';

        $porMoneda = [];
        foreach (array_keys(self::SIN_FILAS) as $tabla) {
            $sql = $simular
                ? "SELECT x.moneda_codigo, count(*) FROM {$tabla} x JOIN {$cambios} ON r.codigo = x.moneda_codigo
                   WHERE x.tasa_a_usd = r.anterior GROUP BY x.moneda_codigo"
                : "WITH u AS (UPDATE {$tabla} x SET tasa_a_usd = r.nueva FROM {$cambios}
                              WHERE x.moneda_codigo = r.codigo AND x.tasa_a_usd = r.anterior
                              RETURNING x.moneda_codigo)
                   SELECT moneda_codigo, count(*) FROM u GROUP BY moneda_codigo";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':codigos' => $codigos, ':anteriores' => $anteriores, ':nuevas' => $nuevas]);
            /** @var array<string, int|string> $cuentas */
            $cuentas = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($cuentas as $moneda => $cantidad) {
                $porMoneda[$moneda] ??= self::SIN_FILAS;
                $porMoneda[$moneda][$tabla] = (int) $cantidad;
            }
        }
        ksort($porMoneda);

        return $porMoneda;
    }
}
