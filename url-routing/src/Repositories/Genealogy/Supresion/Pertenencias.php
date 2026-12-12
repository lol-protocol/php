<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

use App\Repositories\Repository;

/**
 * Where a persona belongs besides her family: colecciones, organizaciones and the ids that redirect to her.
 * Part of the acceso a persona has to what the site holds about her (see AccesoPersona).
 */
final class Pertenencias extends Repository
{
    /** @return list<array{id: int, nombre: mixed, publica: bool}> */
    public function colecciones(int $id): array
    {
        return array_map(
            static fn(array $coleccion): array => [
                'id' => (int)$coleccion['id'],
                'nombre' => $coleccion['nombre'],
                'publica' => (bool)$coleccion['publica'],
            ],
            $this->db->fetchAll(
                'SELECT c.id, c.nombre, c.publica FROM coleccion_personas cp JOIN colecciones c ON c.id = cp.coleccion_id
                  WHERE cp.persona_id = ? ORDER BY c.id',
                [$id]
            )
        );
    }

    /** @return list<array<string, mixed>> */
    public function organizaciones(int $id): array
    {
        return $this->db->fetchAll(
            'SELECT o.id, o.nombre, m.rol, m.desde, m.hasta
               FROM organizacion_miembros m JOIN organizaciones o ON o.id = m.organizacion_id
              WHERE m.persona_id = ? ORDER BY o.id, m.rol',
            [$id]
        );
    }

    /** @return list<int> */
    public function idsQueRedirigen(int $id): array
    {
        return array_map(
            'intval',
            array_column($this->db->fetchAll('SELECT id FROM persona_alias WHERE persona_id = ? ORDER BY id', [$id]), 'id')
        );
    }
}
