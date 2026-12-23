<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Nucleo\Database;
use App\Vista\Paginacion;
use Generator;
use PDO;

/**
 * El listado de la pantalla de Cobranza y su descarga CSV: los dos salen de la misma consulta, armada una sola vez, para que lo
 * que se ve y lo que se exporta no puedan discrepar en alcance ni en orden. Parte de CarteraAbierta::saldosAbiertosSql(), la
 * unica definicion de cartera. Salio de CobranzaRepository, que conserva listado() y exportar() delegando aca y se queda con los
 * alcances y ordenes que se pueden pedir (ALCANCES y ORDENES) y con los totales de la cartera.
 *
 * @phpstan-import-type Pagina from Paginacion
 */
final class ListadoDeCobranza
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Una pagina de clientes con saldo abierto. Cada fila: el cliente (con su email
     * y su pais), cuantas boletas debe, su saldo y su saldo vencido en USD, y los dias
     * de la boleta que lleva mas tiempo vencida (cero o negativo = ninguna vencida).
     * Cualquier alcance u orden desconocido cuenta como el primero de su lista.
     *
     * @return Pagina
     */
    public function pagina(string $alcance, string $orden, int $pagina = 1): array
    {
        $consulta = self::consultaDelListado($alcance, $orden);

        return Paginacion::consultar(
            $this->db,
            columnas: $consulta['columnas'],
            desde: $consulta['desde'],
            orden: $consulta['orden'],
            params: [],
            pagina: $pagina,
        );
    }

    /**
     * TODOS los clientes que pagina() mostraria con ese alcance y orden (todas las
     * paginas), de a uno y en el mismo orden, para exportarlos: ver Paginacion::recorrer().
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function todos(string $alcance, string $orden): Generator
    {
        $consulta = self::consultaDelListado($alcance, $orden);

        return Paginacion::recorrer($this->db, $consulta['columnas'], $consulta['desde'], $consulta['orden'], []);
    }

    /**
     * La consulta del listado de Cobranza, armada una sola vez para que la pagina que se
     * ve y lo que se exporta no puedan discrepar en alcance ni en orden.
     *
     * @return array{columnas: string, desde: string, orden: string}
     */
    private static function consultaDelListado(string $alcance, string $orden): array
    {
        $filtro = $alcance === 'todos' ? '' : ' WHERE t.vencido_usd > 0';
        // Orden total, con desempate por cliente: si no, dos clientes empatados pueden
        // cambiar de lugar entre una pagina y la siguiente. Nunca viene de la URL: sale
        // de este match.
        $ordenSql = match ($orden) {
            'antiguedad' => 't.dias_mayor_vencimiento DESC, t.vencido_usd DESC, t.cliente_id',
            'saldo' => 't.saldo_usd DESC, t.cliente_id',
            'cliente' => 't.nombre ASC, t.cliente_id',
            default => 't.vencido_usd DESC, t.dias_mayor_vencimiento DESC, t.cliente_id',
        };

        return [
            'columnas' => 't.*',
            'desde' => '(' . self::porClienteSql() . ") t{$filtro}",
            'orden' => $ordenSql,
        ];
    }

    private static function porClienteSql(): string
    {
        return 'SELECT c.id AS cliente_id, c.nombre, c.email, c.ciudad, p.nombre AS pais,
                       COUNT(*) AS boletas,
                       SUM(s.saldo_usd) AS saldo_usd,
                       COALESCE(SUM(s.saldo_usd) FILTER (WHERE s.dias_vencido > 0), 0) AS vencido_usd,
                       MAX(s.dias_vencido) AS dias_mayor_vencimiento
                FROM (' . CarteraAbierta::saldosAbiertosSql() . ') s
                JOIN clientes c ON c.id = s.cliente_id
                JOIN paises p ON p.codigo = c.pais_codigo
                GROUP BY c.id, c.nombre, c.email, c.ciudad, p.nombre';
    }
}
