<?php

declare(strict_types=1);

namespace App\Repositories\POS\Producto;

/**
 * The variants of a product, by product or by SKU.
 *
 * Part of App\Repositories\POS\ProductoRepository (its constants and state): it only holds the methods.
 */
trait Variantes
{
    /**
     * The cart deals in SKUs: a variant plus the product it belongs to.
     *
     * @return array<string, mixed>|null
     */
    public function variantePorSku(string $sku): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT v.sku, v.nombre AS variante_nombre, v.stock,
                    COALESCE(v.precio_centavos, p.precio_centavos) AS precio_centavos, p.moneda,
                    p.id AS producto_id, p.nombre AS producto_nombre, p.activo
               FROM variantes v JOIN productos p ON p.id = v.producto_id
              WHERE v.sku = ?',
            [$sku]
        );

        if ($row !== null) {
            $row['activo'] = (bool)$row['activo'];
        }

        return $row;
    }

    /**
     * Batched variantePorSku(), for pages that look up several SKUs at once
     * (the cart) instead of one query per line.
     *
     * @param list<string> $skus
     * @return array<string, array<string, mixed>> sku => row, only for SKUs that exist
     */
    public function variantesPorSkus(array $skus): array
    {
        if ($skus === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($skus), '?'));
        $rows = $this->db->fetchAll(
            "SELECT v.sku, v.nombre AS variante_nombre, v.stock,
                    COALESCE(v.precio_centavos, p.precio_centavos) AS precio_centavos, p.moneda,
                    p.id AS producto_id, p.nombre AS producto_nombre, p.activo
               FROM variantes v JOIN productos p ON p.id = v.producto_id
              WHERE v.sku IN ({$placeholders})",
            $skus
        );

        $porSku = [];
        foreach ($rows as $row) {
            $row['activo'] = (bool)$row['activo'];
            $porSku[$row['sku']] = $row;
        }

        return $porSku;
    }

    /** @return list<array> variants with their effective price and stock */
    public function variantes(int $id): array
    {
        return $this->db->fetchAll(
            'SELECT v.sku, v.nombre, v.stock,
                    COALESCE(v.precio_centavos, p.precio_centavos) AS precio_centavos, p.moneda
               FROM variantes v JOIN productos p ON p.id = v.producto_id
              WHERE v.producto_id = ?
              ORDER BY v.sku',
            [$id]
        );
    }
}
