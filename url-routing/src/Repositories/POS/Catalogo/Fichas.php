<?php

declare(strict_types=1);

namespace App\Repositories\POS\Catalogo;

/**
 * One attribute, tag, collection or group, and the subgroups of a group.
 *
 * Part of App\Repositories\POS\CatalogoRepository (its constants and state): it only holds the methods.
 */
trait Fichas
{
    /**
     * @return array<string, mixed>|null
     */
    public function atributo(int $id): ?array
    {
        return $this->db->fetchOne('SELECT id, tipo, nombre, valor FROM atributos WHERE id = ?', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function etiqueta(int $id): ?array
    {
        return $this->db->fetchOne('SELECT id, nombre FROM etiquetas WHERE id = ?', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function coleccion(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, nombre, descripcion, inicio, fin FROM colecciones WHERE id = ?',
            [$id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function grupo(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT g.id, g.nombre, g.padre_id, pg.nombre AS padre_nombre
               FROM grupos g LEFT JOIN grupos pg ON pg.id = g.padre_id
              WHERE g.id = ?',
            [$id]
        );
    }

    /** @return list<array> */
    public function subgrupos(int $id): array
    {
        return $this->db->fetchAll('SELECT id, nombre FROM grupos WHERE padre_id = ? ORDER BY nombre', [$id]);
    }
}
