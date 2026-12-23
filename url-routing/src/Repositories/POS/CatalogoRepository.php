<?php

declare(strict_types=1);

namespace App\Repositories\POS;

use App\Repositories\POS\Catalogo\Fichas;
use App\Repositories\POS\Catalogo\Productos;
use App\Repositories\Repository;

/**
 * The catalog's grouping entities — attribute, tag, collection, category —
 * share one shape: find by id, then list the active products in it.
 */
final class CatalogoRepository extends Repository
{
    use Fichas;
    use Productos;

    private const PRODUCTO = 'SELECT ' . ProductoRepository::RESUMEN . ' FROM productos p ';

    /** SQL: the active products of a category or of its subcategories. Parameters: true, the id, the id. */
    private const DE_LA_CATEGORIA = 'p.activo = ? AND (p.grupo_id = ? OR p.grupo_id IN (SELECT id FROM grupos WHERE padre_id = ?))';

    /**
     * Name search for the listing page, by catalog type.
     *
     * @return list<array{id: int, nombre: string}>
     */
    public function buscar(string $tipo, string $texto, int $limit = 50, int $offset = 0): array
    {
        $tabla = match ($tipo) {
            'atributo' => 'atributos',
            'etiqueta' => 'etiquetas',
            'coleccion' => 'colecciones',
            'grupo' => 'grupos',
            default => throw new \InvalidArgumentException("Not a catalog type: {$tipo}"),
        };

        return array_map(static fn(array $fila): array => ['id' => (int)$fila['id'], 'nombre' => (string)$fila['nombre']], $this->db->fetchAll(
            "SELECT id, nombre FROM {$tabla} WHERE " . self::sinAcentos('nombre') . self::LIKE_ESCAPED . " ORDER BY nombre, id"
                . self::page($limit, $offset),
            [self::patron($texto)]
        ));
    }
}
