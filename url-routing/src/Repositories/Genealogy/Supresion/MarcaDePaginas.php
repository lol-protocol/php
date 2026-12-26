<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

/**
 * Telling search engines to read again the pages that lose something when a persona is erased.
 *
 * Part of App\Repositories\Genealogy\Supresion\Borrado (its $this->db): it only holds the method.
 */
trait MarcaDePaginas
{
    /**
     * Moves the `actualizado_en` of the pages that lose something when she goes (her children's, the people she was
     * linked to, the organizations and colecciones she was in, the events she shared), so a search engine is told
     * to read them again. Before the deletes: it finds them through the rows that are about to go.
     */
    private function marcarCambiadas(int $id): void
    {
        $ahora = 'actualizado_en = CURRENT_TIMESTAMP';
        $this->db->ejecutar("UPDATE personas SET {$ahora} WHERE padre_id = ? OR madre_id = ?", [$id, $id]);
        $this->db->ejecutar(
            "UPDATE personas SET {$ahora} WHERE id IN (SELECT persona_b FROM vinculos WHERE persona_a = ?
                                                       UNION SELECT persona_a FROM vinculos WHERE persona_b = ?)",
            [$id, $id]
        );
        $this->db->ejecutar("UPDATE organizaciones SET {$ahora} WHERE id IN (SELECT organizacion_id FROM organizacion_miembros WHERE persona_id = ?)", [$id]);
        $this->db->ejecutar("UPDATE colecciones SET {$ahora} WHERE id IN (SELECT coleccion_id FROM coleccion_personas WHERE persona_id = ?)", [$id]);
        $this->db->ejecutar("UPDATE sucesos SET {$ahora} WHERE id IN (SELECT suceso_id FROM suceso_participantes WHERE persona_id = ?)", [$id]);
    }
}
