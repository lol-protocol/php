<?php

declare(strict_types=1);

namespace App\Repositories\Cartera;

use App\Nucleo\Database;
use App\Vista\Paginacion;
use Generator;
use PDO;

/**
 * La lista de cobranza: quien debe, cuanto y desde cuando. Es la cartera pendiente
 * (la misma que suma el Dashboard) vista por cliente en vez de por tramo de
 * antiguedad. Sale de CarteraAbierta::saldosAbiertosSql(), la unica
 * definicion de cartera, asi que el total de esta lista y el del Dashboard no pueden
 * discrepar. Todo en USD a la tasa de hoy, como la cartera: es plata por cobrar.
 *
 * Un saldo vencido es el de una boleta cuyo vencimiento ya paso (vence hoy = al dia,
 * la misma regla que EstadoBoleta).
 *
 * @phpstan-import-type Pagina from Paginacion
 */
final class CobranzaRepository
{
    /** Que clientes se listan; el primero es el que se ve si no se pide otro. */
    public const ALCANCES = ['vencidos' => 'Con saldo vencido', 'todos' => 'Todo el saldo abierto'];

    /** Como se ordenan; el primero es el que se ve si no se pide otro. */
    public const ORDENES = [
        'vencido' => 'Mayor monto vencido',
        'antiguedad' => 'Más días de vencimiento',
        'saldo' => 'Mayor saldo total',
        'cliente' => 'Nombre del cliente',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * El valor pedido por URL si es uno de $permitidos, y '' si no es ninguno (la pantalla avisa y usa el primero).
     *
     * @deprecated Desde 2026-11-06: la pantalla usa Filtros::opcion() y Filtros::opcionInexistente(),
     *             los mismos de todas las listas. Sin llamadores; se conserva como referencia.
     */
    public static function opcionPedida(string $pedido, array $permitidos): string
    {
        return array_key_exists($pedido, $permitidos) ? $pedido : '';
    }

    /**
     * Una pagina de clientes con saldo abierto (cualquier alcance u orden desconocido cuenta como el primero de su lista): ver
     * ListadoDeCobranza.
     *
     * @return Pagina
     */
    public function listado(string $alcance, string $orden, int $pagina = 1): array
    {
        return (new ListadoDeCobranza())->pagina($alcance, $orden, $pagina);
    }

    /**
     * TODOS los clientes que listado() mostraria con ese alcance y orden (todas las paginas), de a uno y en el mismo orden, para
     * exportarlos: ver ListadoDeCobranza.
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function exportar(string $alcance, string $orden): Generator
    {
        return (new ListadoDeCobranza())->exportar($alcance, $orden);
    }

    /**
     * Los totales de toda la cartera, sin importar el filtro de la pantalla: cuantos
     * clientes deben, cuanto es el saldo abierto (el mismo numero que el Dashboard
     * llama «Cartera pendiente») y cuanto de eso ya esta vencido.
     *
     * @return array{clientes: int, saldo_usd: float, vencido_usd: float}
     */
    public function resumen(): array
    {
        $fila = $this->db->query(
            'SELECT COUNT(DISTINCT s.cliente_id) AS clientes,
                    COALESCE(SUM(s.saldo_usd), 0) AS saldo_usd,
                    COALESCE(SUM(s.saldo_usd) FILTER (WHERE s.dias_vencido > 0), 0) AS vencido_usd
             FROM (' . CarteraAbierta::saldosAbiertosSql() . ') s'
        )->fetch();

        return [
            'clientes' => (int) $fila['clientes'],
            'saldo_usd' => (float) $fila['saldo_usd'],
            'vencido_usd' => (float) $fila['vencido_usd'],
        ];
    }
}
