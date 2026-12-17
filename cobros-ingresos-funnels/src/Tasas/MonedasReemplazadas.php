<?php

declare(strict_types=1);

namespace App\Tasas;

use App\Nucleo\Database;
use PDO;

/**
 * Las monedas que otra reemplazo (monedas.reemplazada_por, migracion 016: el ZWL por el ZWG, el BGN por el euro)
 * no se toman de la fuente: valen su equivalencia fija con el reemplazo, que si trae la fuente.
 */
final class MonedasReemplazadas
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Las tasas de la fuente con las de las monedas reemplazadas ya derivadas: unidades de la reemplazada por USD =
     * unidades de su reemplazo por USD x unidades_por_reemplazo (si 1 USD = 0,86 EUR, 1 USD = 0,86 x 1,95583 BGN).
     * Lo que la fuente diga de la reemplazada, y lo que haya rechazado de ella, se descarta: manda la equivalencia.
     * Si la fuente no trae el reemplazo (o lo rechazo), la reemplazada queda como la dijo la fuente: sin dato.
     *
     * @return array{unidades: array<string, string>, rechazadas: array<string, string>}
     */
    public function derivar(RespuestaDeTasas $respuesta): array
    {
        $unidades = $respuesta->unidadesPorUsd;
        $rechazadas = $respuesta->rechazadas;

        /** @var list<array{codigo: string, reemplazada_por: string, unidades_por_reemplazo: string}> $reemplazadas */
        $reemplazadas = $this->db->query(
            'SELECT codigo, reemplazada_por, unidades_por_reemplazo FROM monedas WHERE reemplazada_por IS NOT NULL ORDER BY codigo'
        )->fetchAll();
        $multiplicar = $this->db->prepare('SELECT (:unidades::numeric * :equivalencia::numeric)::text');
        foreach ($reemplazadas as $moneda) {
            $reemplazo = $moneda['reemplazada_por'];
            if (!isset($respuesta->unidadesPorUsd[$reemplazo])) {
                continue;
            }
            $multiplicar->execute([':unidades' => $respuesta->unidadesPorUsd[$reemplazo], ':equivalencia' => $moneda['unidades_por_reemplazo']]);
            $unidades[$moneda['codigo']] = (string) $multiplicar->fetchColumn();
            unset($rechazadas[$moneda['codigo']]);
        }

        return ['unidades' => $unidades, 'rechazadas' => $rechazadas];
    }
}
