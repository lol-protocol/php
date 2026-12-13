<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Retiro;

/**
 * The pedidos the owner reviews: the pending ones, the hidden ones nobody decided and the decided ones.
 *
 * Part of App\Repositories\Genealogy\RetiroRepository (its constants and $this->db): it only holds the methods.
 */
trait Listados
{
    /**
     * The pedidos still waiting for the owner, oldest first, with the whole hours each has waited at $ahora (a
     * unix time, for tests). Nothing about who asked or what they wrote: this is what a cron job mails.
     *
     * @return list<array{id: int, tipo: string, recurso_id: int, motivo: string, creado_en: string, horas: int}>
     */
    public function pendientes(?int $ahora = null): array
    {
        $ahora ??= time();
        $filas = $this->db->fetchAll(
            "SELECT id, tipo, recurso_id, motivo, creado_en FROM pedidos_retiro WHERE estado = 'pendiente' ORDER BY creado_en, id"
        );

        return array_map(static fn(array $f): array => [
            'id' => (int)$f['id'],
            'tipo' => (string)$f['tipo'],
            'recurso_id' => (int)$f['recurso_id'],
            'motivo' => (string)$f['motivo'],
            'creado_en' => (string)$f['creado_en'],
            'horas' => max(0, intdiv($ahora - (int)strtotime((string)$f['creado_en']), 3600)),
        ], $filas);
    }

    /**
     * The pedidos that are hidden and still wait for the owner's decision, oldest first, with the whole days each has
     * been hidden (since its last 'oculto' event) at $ahora. A pedido stops being listed by pendientes() the moment it is hidden (by the owner or by
     * the cron job), and while nobody decides it the page stays gone and the sender's e-mail and text stay stored:
     * this is what keeps them from being forgotten. Nothing about who asked or what they wrote.
     *
     * @return list<array{id: int, tipo: string, recurso_id: int, motivo: string, desde: string, dias: int}>
     */
    public function ocultosSinDecidir(?int $ahora = null): array
    {
        $ahora ??= time();
        $filas = $this->db->fetchAll(
            "SELECT p.id, p.tipo, p.recurso_id, p.motivo,
                    (SELECT MAX(e.ocurrido_en) FROM pedido_retiro_eventos e WHERE e.pedido_id = p.id AND e.estado = 'oculto') AS desde
               FROM pedidos_retiro p WHERE p.estado = 'oculto' ORDER BY desde, p.id"
        );

        return array_map(static fn(array $f): array => [
            'id' => (int)$f['id'],
            'tipo' => (string)$f['tipo'],
            'recurso_id' => (int)$f['recurso_id'],
            'motivo' => (string)$f['motivo'],
            'desde' => (string)$f['desde'],
            'dias' => max(0, intdiv($ahora - (int)strtotime((string)$f['desde']), 86400)),
        ], $filas);
    }

    /**
     * Every pedido still pending, then the $resueltos most recent decided ones (the newest first), each with its
     * 'eventos'. The decided ones are capped because nothing ever removes them: the queue in /0/3/ would get slower
     * with every year. Three queries whatever the number of pedidos.
     *
     * @return list<array<string, mixed>>
     */
    public function todos(int $resueltos = self::RESUELTOS_VISIBLES): array
    {
        $columnas = 'id, tipo, recurso_id, motivo, detalle, contacto, estado, creado_en, marcas, depurado_en';
        $pedidos = [
            ...$this->db->fetchAll("SELECT {$columnas} FROM pedidos_retiro WHERE estado = 'pendiente' ORDER BY creado_en DESC, id DESC"),
            ...$this->db->fetchAll(
                "SELECT {$columnas} FROM pedidos_retiro WHERE estado <> 'pendiente' ORDER BY creado_en DESC, id DESC LIMIT " . max(0, $resueltos)
            ),
        ];

        $eventos = [];
        foreach (array_chunk(array_column($pedidos, 'id'), 500) as $ids) {
            $marcas = implode(', ', array_fill(0, count($ids), '?'));
            foreach ($this->db->fetchAll(
                "SELECT pedido_id, ocurrido_en, estado, nota FROM pedido_retiro_eventos WHERE pedido_id IN ({$marcas}) ORDER BY pedido_id, orden",
                $ids
            ) as $e) {
                $eventos[$e['pedido_id']][] = ['ocurrido_en' => $e['ocurrido_en'], 'estado' => $e['estado'], 'nota' => $e['nota']];
            }
        }
        foreach ($pedidos as &$pedido) {
            $pedido['eventos'] = $eventos[$pedido['id']] ?? [];
        }

        return $pedidos;
    }
}
