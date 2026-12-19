<?php

declare(strict_types=1);

namespace App\Repositories\POS\Producto;

/**
 * The attributes and tags of a product.
 *
 * Part of App\Repositories\POS\ProductoRepository (its constants and state): it only holds the methods.
 */
trait Detalle
{
    /** @return list<array> the product's attributes, grouped by type in order */
    public function atributos(int $id): array
    {
        return $this->db->fetchAll(
            'SELECT a.id, a.tipo, a.nombre, a.valor
               FROM producto_atributos pa JOIN atributos a ON a.id = pa.atributo_id
              WHERE pa.producto_id = ?
              ORDER BY a.tipo, a.id',
            [$id]
        );
    }

    /** @return list<array> */
    public function etiquetas(int $id): array
    {
        return $this->db->fetchAll(
            'SELECT e.id, e.nombre
               FROM producto_etiquetas pe JOIN etiquetas e ON e.id = pe.etiqueta_id
              WHERE pe.producto_id = ?
              ORDER BY e.nombre',
            [$id]
        );
    }
}
