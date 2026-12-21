<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Coleccion\Miembros;
use App\Repositories\Repository;

final class ColeccionRepository extends Repository
{
    use Miembros;

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT c.id, c.nombre, c.descripcion, c.usuario_id, c.publica, u.nombre AS autor,
                    (SELECT COUNT(*) FROM coleccion_personas cp WHERE cp.coleccion_id = c.id) AS total_personas
               FROM colecciones c JOIN usuarios u ON u.id = c.usuario_id
              WHERE c.id = ?',
            [$id]
        );

        if ($row !== null) {
            // SQLite returns 0/1 where PostgreSQL returns a real boolean.
            $row['publica'] = (bool)$row['publica'];
        }

        return $row;
    }

    /**
     * Private trees (publica = false) are left out unless $incluirPrivadas:
     * a search must not even reveal that they exist.
     *
     * @return list<array>
     */
    public function buscar(string $texto, int $limit = 50, int $offset = 0, bool $incluirPrivadas = false): array
    {
        return $this->db->fetchAll(
            'SELECT id, nombre FROM colecciones WHERE ' . self::sinAcentos('nombre') . self::LIKE_ESCAPED
                . ($incluirPrivadas ? '' : ' AND publica') . $this->sinRetiradas('coleccion', 'colecciones.id') . ' ORDER BY nombre, id'
                . self::page($limit, $offset),
            [self::patron($texto)]
        );
    }
}
