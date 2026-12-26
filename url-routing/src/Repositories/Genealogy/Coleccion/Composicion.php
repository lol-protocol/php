<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Coleccion;

/**
 * Adding personas to a collection and removing them.
 *
 * Neither moves the collection's `actualizado_en`: its description did not change, and a newer date would send it back to
 * the review queue and hide it from visitors (see Privacidad\Textos).
 *
 * Part of App\Repositories\Genealogy\ColeccionRepository (its constants and state): it only holds the methods.
 */
trait Composicion
{
    /**
     * Adds the personas that exist and are not in it yet.
     *
     * @param list<int> $personas
     * @return int how many were added
     */
    public function agregar(int $id, array $personas): int
    {
        return $personas === [] ? 0 : $this->db->ejecutar(
            'INSERT INTO coleccion_personas (coleccion_id, persona_id)
             SELECT c.id, p.id FROM colecciones c CROSS JOIN personas p
              WHERE c.id = ? AND p.id IN (' . self::interrogantes(count($personas)) . ')
             ON CONFLICT (coleccion_id, persona_id) DO NOTHING',
            [$id, ...$personas]
        );
    }

    /**
     * Takes them out of this collection; the personas themselves, and the other collections they are in, stay.
     *
     * @param list<int> $personas
     * @return int how many were removed
     */
    public function quitar(int $id, array $personas): int
    {
        return $personas === [] ? 0 : $this->db->ejecutar(
            'DELETE FROM coleccion_personas WHERE coleccion_id = ? AND persona_id IN (' . self::interrogantes(count($personas)) . ')',
            [$id, ...$personas]
        );
    }
}
