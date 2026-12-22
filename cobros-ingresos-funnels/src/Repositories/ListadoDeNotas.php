<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Nucleo\Database;
use App\Vista\Paginacion;
use Generator;
use PDO;

/**
 * El listado de notas de credito de la pantalla (`?page=notas`) y su descarga CSV (`?page=notas-csv`): los dos salen de
 * la misma consulta, armada una sola vez, para que lo que se ve y lo que se exporta no puedan discrepar en filtro ni en
 * orden. Separado de NotaCreditoRepository, que guarda, busca y suma las notas; los estados que se pueden pedir
 * (NotaCreditoRepository::ESTADOS) siguen alli, porque tambien los usan la pantalla y el controlador.
 *
 * @phpstan-import-type Pagina from Paginacion
 */
final class ListadoDeNotas
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Una pagina de notas segun su estado: 'pendientes' (la devolucion todavia no
     * se hizo, y se ven primero las mas viejas, que son las que llevan mas tiempo
     * esperando), 'devueltas' o 'todas' (las mas recientes primero). Cualquier otro
     * valor cuenta como 'pendientes'.
     *
     * @return Pagina
     */
    public function listado(string $estado, int $pagina = 1): array
    {
        $consulta = $this->consultaDelListado($estado);

        return Paginacion::consultar(
            $this->db,
            columnas: $consulta['columnas'],
            desde: $consulta['desde'],
            orden: $consulta['orden'],
            params: [],
            pagina: $pagina,
            desdeDelConteo: $consulta['desdeDelConteo'],
        );
    }

    /**
     * TODAS las notas que listado() mostraria con ese estado (todas las paginas), de a una y en el
     * mismo orden, para exportarlas: ver Paginacion::recorrer().
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function exportar(string $estado): Generator
    {
        $consulta = $this->consultaDelListado($estado);

        return Paginacion::recorrer($this->db, $consulta['columnas'], $consulta['desde'], $consulta['orden'], []);
    }

    /**
     * La consulta del listado de notas, armada una sola vez para que la pagina que se ve y lo que se
     * exporta no puedan discrepar en filtro ni en orden.
     *
     * @return array{columnas: string, desde: string, orden: string, desdeDelConteo: string}
     */
    private function consultaDelListado(string $estado): array
    {
        $filtro = match ($estado) {
            'devueltas' => ' WHERE n.fecha_devolucion IS NOT NULL',
            'todas' => '',
            default => ' WHERE n.fecha_devolucion IS NULL',
        };
        $pendientes = $estado !== 'devueltas' && $estado !== 'todas';

        return [
            'columnas' => 'n.id, n.boleta_id, n.cliente_id, c.nombre AS cliente, n.monto, n.moneda_codigo,
                    n.fecha, n.motivo, n.fecha_devolucion',
            'desde' => "notas_credito n JOIN clientes c ON c.id = n.cliente_id{$filtro}",
            'orden' => $pendientes ? 'n.fecha ASC, n.id ASC' : 'n.fecha DESC, n.id DESC',
            'desdeDelConteo' => "notas_credito n{$filtro}",
        ];
    }
}
