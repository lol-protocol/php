<?php

declare(strict_types=1);

namespace App\Repositories\POS\Orden;

use App\Repositories\POS\ProductoRepository;
use App\Repositories\POS\SinStock;

/**
 * The inserts of a new order inside the transaction crear() opens: sell each line's stock, copy its name and price,
 * and write the order and its lines.
 *
 * Part of App\Repositories\POS\OrdenRepository (its $this->db and agregarEvento()): it only holds the method.
 */
trait Alta
{
    /**
     * @return array{id: int, codigo: string}
     * @param array<int|string, int> $items
     */
    private function insertar(array $items, string $direccion, int $usuarioId): array
    {
        $variantes = (new ProductoRepository($this->db))->variantesPorSkus(array_map('strval', array_keys($items)));
        $lineas = [];
        $total = 0;
        $moneda = null;

        foreach ($items as $sku => $cantidad) {
            $sku = (string)$sku;
            $variante = $variantes[$sku] ?? null;
            $nombre = $variante === null ? $sku : $variante['producto_nombre'] . ' — ' . $variante['variante_nombre'];
            $vendida = $variante !== null && $variante['activo'] && $this->db->ejecutar(
                'UPDATE variantes SET stock = stock - ? WHERE sku = ? AND stock >= ?',
                [$cantidad, $sku, $cantidad]
            ) === 1;
            if (!$vendida) {
                throw new SinStock($nombre);
            }
            if ($moneda !== null && $variante['moneda'] !== $moneda) {
                throw new \DomainException('Una orden no puede mezclar monedas.');
            }

            $moneda = $variante['moneda'];
            $total += $variante['precio_centavos'] * $cantidad;
            $lineas[] = [$sku, $variante['producto_id'], $nombre, $cantidad, $variante['precio_centavos']];
        }

        $id = $this->db->siguienteNumero('ordenes', 'id');
        $codigo = random_int(1000000000000000, 9999999999999999);
        $this->db->ejecutar(
            "INSERT INTO ordenes (id, codigo, usuario_id, estado, total_centavos, moneda, direccion_envio)
             VALUES (?, ?, ?, 'pendiente', ?, ?, ?)",
            [$id, $codigo, $usuarioId, $total, $moneda, $direccion]
        );
        foreach ($lineas as [$sku, $productoId, $nombre, $cantidad, $precio]) {
            $this->db->ejecutar(
                'INSERT INTO orden_items (orden_id, sku, producto_id, nombre, cantidad, precio_unitario_centavos) VALUES (?, ?, ?, ?, ?, ?)',
                [$id, $sku, $productoId, $nombre, $cantidad, $precio]
            );
        }
        $this->agregarEvento($id, 'pendiente', 'Orden recibida.');

        return ['id' => $id, 'codigo' => (string)$codigo];
    }
}
