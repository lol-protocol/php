<?php

declare(strict_types=1);

namespace App\Repositories\POS;

use App\Repositories\POS\Producto\Detalle;
use App\Repositories\POS\Producto\Variantes;
use App\Repositories\Repository;

final class ProductoRepository extends Repository
{
    use Variantes;
    use Detalle;

    public const RESUMEN = 'p.id, p.nombre, p.precio_centavos, p.moneda';

    /**
     * Returns discontinued products too — the page says so instead of 404ing old links.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT p.id, p.nombre, p.descripcion, p.precio_centavos, p.moneda, p.activo,
                    p.grupo_id, g.nombre AS grupo_nombre
               FROM productos p LEFT JOIN grupos g ON g.id = p.grupo_id
              WHERE p.id = ?',
            [$id]
        );

        if ($row !== null) {
            $row['activo'] = (bool)$row['activo'];
        }

        return $row;
    }

    /** @return list<array> active products whose name matches */
    public function buscar(string $texto, int $limit = 50, int $offset = 0): array
    {
        return $this->db->fetchAll(
            'SELECT ' . self::RESUMEN . ' FROM productos p
              WHERE p.activo = ? AND ' . self::sinAcentos('p.nombre') . self::LIKE_ESCAPED . '
              ORDER BY p.nombre, p.id' . self::page($limit, $offset),
            [true, self::patron($texto)]
        );
    }
}
