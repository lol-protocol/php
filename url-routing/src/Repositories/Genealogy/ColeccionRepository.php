<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Coleccion\Composicion;
use App\Repositories\Genealogy\Coleccion\Miembros;
use App\Repositories\Repository;

final class ColeccionRepository extends Repository
{
    use Composicion;
    use Miembros;

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT c.id, c.nombre, {$this->privacidad->sqlTexto('c', 'descripcion')} AS descripcion, c.usuario_id, c.publica, u.nombre AS autor,
                    (SELECT COUNT(*) FROM coleccion_personas cp WHERE cp.coleccion_id = c.id) AS total_personas
               FROM colecciones c JOIN usuarios u ON u.id = c.usuario_id
              WHERE c.id = ?",
            [$id]
        );

        return $row === null ? null : self::conBooleano('publica')($row);
    }

    /**
     * Publishes the tree or makes it private. It does not move `actualizado_en`: who may see a page is not what it says
     * (see docs/URL_STRUCTURES.md).
     */
    public function fijarPublica(int $id, bool $publica): void
    {
        $this->db->execute('UPDATE colecciones SET publica = ' . ($publica ? 'TRUE' : 'FALSE') . ' WHERE id = ?', [$id]);
    }

    /**
     * Sets the name and the description ('' is stored as none). $porRevisar, when the description is new, moves
     * `actualizado_en`, which hides it from visitors until the owner publishes it (see Privacidad\Textos). A new name
     * alone must not: it would hide a description that was already read.
     */
    public function fijarTextos(int $id, string $nombre, string $descripcion, bool $porRevisar): void
    {
        $this->db->execute(
            'UPDATE colecciones SET nombre = ?, descripcion = ?' . ($porRevisar ? ', actualizado_en = CURRENT_TIMESTAMP' : '') . ' WHERE id = ?',
            [$nombre, $descripcion === '' ? null : $descripcion, $id]
        );
    }

    /**
     * Private trees (publica = false) are left out unless $incluirPrivadas:
     * a search must not even reveal that they exist.
     *
     * @return list<array>
     */
    public function buscar(string $texto, int $limit = 50, int $offset = 0, bool $incluirPrivadas = false): array
    {
        return $this->filasQueContienen(
            'SELECT id, nombre FROM colecciones',
            'nombre',
            $texto,
            ($incluirPrivadas ? '' : ' AND publica') . $this->sinRetiradas('coleccion', 'colecciones.id'),
            'nombre, id',
            $limit,
            $offset
        );
    }
}
