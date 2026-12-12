<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

use App\Repositories\Repository;

/**
 * Erasing again what a restored backup brought back. Part of SupresionRepository.
 */
final class Reaplicacion extends Repository
{
    /**
     * Personas that are in the database although they were erased: what is left after restoring an old backup.
     *
     * @return list<int>
     */
    public function volvieron(): array
    {
        $filas = $this->db->fetchAll('SELECT s.id FROM supresiones_persona s JOIN personas p ON p.id = s.id ORDER BY s.id');

        return array_map('intval', array_column($filas, 'id'));
    }

    /**
     * Removes again every persona volvieron() lists; the record of her erasure is already there.
     *
     * @return list<int> the ids it removed
     */
    public function reaplicar(Borrado $borrado): array
    {
        $ids = $this->volvieron();
        foreach ($ids as $id) {
            $this->db->transaction(function () use ($borrado, $id): void {
                $borrado->borrar($id);
            });
        }

        return $ids;
    }
}
