<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Retiro;

use App\Support\Nucleo\Tiempo;

/**
 * What bin/pedidos-retiro.php runs to keep the queue: hide the late ones and erase the old text (Avisos announces the new ones).
 *
 * Part of App\Repositories\Genealogy\RetiroRepository (its constants and $this->db): it only holds the methods.
 */
trait Mantenimiento
{
    /**
     * Hides ('oculto') every pedido that has waited $horas or more without the owner deciding, and says why in
     * its record. It never overrides a decision: a pedido the owner decides meanwhile is left as they decided.
     *
     * @return list<int> the numbers it hid
     */
    public function ocultarVencidos(int $horas, ?int $ahora = null): array
    {
        $ahora ??= time();
        $ocultados = [];

        foreach ($this->pendientes($ahora) as $pedido) {
            if ($pedido['horas'] < $horas) {
                continue;
            }
            $nota = "Oculto automáticamente: pasaron {$pedido['horas']} horas sin respuesta (plazo de {$horas} h).";
            if ($this->cambiarEstado($pedido['id'], 'oculto', $nota, $ahora, 'pendiente')) {
                $ocultados[] = $pedido['id'];
            }
        }

        return $ocultados;
    }

    /**
     * Erases the personal data (contacto, detalle, marcas) of every pedido already resolved ('retirado' or
     * 'rechazado') whose last event is $meses months old or more, and stamps depurado_en. A pending or hidden
     * pedido is still under review and keeps everything. The number, page, reason, state and history stay.
     *
     * @return list<int> the numbers it purged
     */
    public function depurar(int $meses, ?int $ahora = null): array
    {
        $ahora ??= time();
        $limite = Tiempo::marca(Tiempo::haceMeses($meses, $ahora));

        return $this->db->transaction(function () use ($limite, $ahora): array {
            $ids = $this->db->fetchAll(
                "SELECT p.id FROM pedidos_retiro p
                  WHERE p.estado IN ('retirado', 'rechazado') AND p.depurado_en IS NULL
                    AND (SELECT MAX(e.ocurrido_en) FROM pedido_retiro_eventos e WHERE e.pedido_id = p.id) <= ?
                  ORDER BY p.id",
                [$limite]
            );
            $depurados = [];
            foreach (array_column($ids, 'id') as $id) {
                // The guard makes a run that overlaps another leave the rows to whoever got there first, and not count them.
                $filas = $this->db->execute(
                    "UPDATE pedidos_retiro SET detalle = '', contacto = '', marcas = NULL, depurado_en = ? WHERE id = ? AND depurado_en IS NULL",
                    [Tiempo::marca($ahora), $id]
                );
                if ($filas === 1) {
                    $depurados[] = (int)$id;
                }
            }

            return $depurados;
        });
    }
}
