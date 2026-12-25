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
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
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

        // Una fila que se esta guardando tomo la tasa de ejemplo y aun no se ve: se espera a que termine (y las que llegan
        // despues esperan a esta carga, y ya graban la real). Sin esto se quedaba con la tasa falsa para siempre.
        if (!$simular) {
            $this->db->exec('LOCK TABLE boletas, pagos, notas_credito IN SHARE ROW EXCLUSIVE MODE');
        }

        $porMoneda = [];
        foreach (['boletas', 'pagos', 'notas_credito'] as $tabla) {   // nombres fijos de tablas, nunca entrada de usuario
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
                $porMoneda[$moneda] ??= ['boletas' => 0, 'pagos' => 0, 'notas_credito' => 0];
                $porMoneda[$moneda][$tabla] = (int) $cantidad;
            }
        }
        ksort($porMoneda);

        return $porMoneda;
    }
}
