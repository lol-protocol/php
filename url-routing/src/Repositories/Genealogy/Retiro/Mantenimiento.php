<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Retiro;

/**
 * What bin/pedidos-retiro.php runs: hide the late ones, erase the old text and announce the new ones.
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
        $corte = strtotime("-{$meses} months", $ahora);
        // Con un número de meses entero strtotime() no devuelve false; la comprobación es para que fecha() no reciba un false.
        if ($corte === false) {
            throw new \InvalidArgumentException("No se puede calcular el plazo de {$meses} meses.");
        }
        $limite = self::fecha($corte);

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
                    [self::fecha($ahora), $id]
                );
                if ($filas === 1) {
                    $depurados[] = (int)$id;
                }
            }

            return $depurados;
        });
    }

    /**
     * Claims the pedidos nobody has been told about yet (still pending or hidden: one the owner already decided needs
     * no alert) and stamps each with avisado_en, oldest first. The claim is the stamp: the UPDATE only takes a row
     * whose avisado_en is still empty and the count of rows it changed decides, so two runs that overlap never
     * announce the same pedido twice. Nothing about who asked or what they wrote: this is what a cron job mails.
     *
     * @return list<array{id: int, tipo: string, recurso_id: int, motivo: string, estado: string, creado_en: string}>
     */
    public function avisarNuevos(?int $ahora = null): array
    {
        return $this->db->transaction(function () use ($ahora): array {
            $filas = $this->db->fetchAll(
                "SELECT id, tipo, recurso_id, motivo, estado, creado_en FROM pedidos_retiro
                  WHERE avisado_en IS NULL AND estado IN ('pendiente', 'oculto') ORDER BY creado_en, id"
            );
            $nuevos = [];
            foreach ($filas as $fila) {
                if ($this->db->execute('UPDATE pedidos_retiro SET avisado_en = ? WHERE id = ? AND avisado_en IS NULL', [self::fecha($ahora), $fila['id']]) === 1) {
                    $nuevos[] = [
                        'id' => (int)$fila['id'],
                        'tipo' => (string)$fila['tipo'],
                        'recurso_id' => (int)$fila['recurso_id'],
                        'motivo' => (string)$fila['motivo'],
                        'estado' => (string)$fila['estado'],
                        'creado_en' => (string)$fila['creado_en'],
                    ];
                }
            }

            return $nuevos;
        });
    }
}
