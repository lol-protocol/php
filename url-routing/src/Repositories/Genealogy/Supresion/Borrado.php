<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

use App\Repositories\Repository;

/**
 * The deletes that erase a persona, and the count of what they would remove. Part of SupresionRepository: the
 * caller opens the transaction.
 */
final class Borrado extends Repository
{
    /** Join tables keyed by persona_id whose rows go with her. */
    private const RELACIONES = ['organizacion_miembros', 'coleccion_personas', 'persona_alias', 'entregas_persona'];

    /**
     * What borrar() would remove, without changing anything.
     *
     * @return array<string, int> what => how many rows
     */
    public function resumen(int $id): array
    {
        $exclusivos = $this->sucesosExclusivos($id);
        $participaciones = (int)$this->db->fetchValue('SELECT COUNT(*) FROM suceso_participantes WHERE persona_id = ?', [$id]);

        $enlacesARegistros = 0;
        foreach ($exclusivos as $suceso) {
            $enlacesARegistros += (int)$this->db->fetchValue('SELECT COUNT(*) FROM registro_sucesos WHERE suceso_id = ?', [$suceso]);
        }

        $resumen = [
            'sucesos_que_se_borran' => count($exclusivos),
            'sucesos_compartidos_que_se_conservan' => $participaciones - count($exclusivos),
            'enlaces_a_registros_que_se_quitan' => $enlacesARegistros,
            'vinculos' => (int)$this->db->fetchValue('SELECT COUNT(*) FROM vinculos WHERE persona_a = ? OR persona_b = ?', [$id, $id]),
            'hijos_que_pierden_el_enlace' => (int)$this->db->fetchValue('SELECT COUNT(*) FROM personas WHERE padre_id = ? OR madre_id = ?', [$id, $id]),
        ];
        foreach (self::RELACIONES as $tabla) {
            $resumen[$tabla] = (int)$this->db->fetchValue("SELECT COUNT(*) FROM {$tabla} WHERE persona_id = ?", [$id]);
        }

        return $resumen;
    }

    /**
     * The deletes themselves, inside the caller's transaction. Order matters: nothing may still point at a row when
     * it goes (foreign keys), so events and links go before the persona.
     *
     * @return array<string, int> what was removed (see resumen())
     */
    public function borrar(int $id): array
    {
        $resumen = $this->resumen($id);
        $exclusivos = $this->sucesosExclusivos($id);
        $this->marcarCambiadas($id);

        $this->db->execute('DELETE FROM suceso_participantes WHERE persona_id = ?', [$id]);
        foreach ($exclusivos as $suceso) {
            $this->db->execute('DELETE FROM registro_sucesos WHERE suceso_id = ?', [$suceso]);
            $this->db->execute('DELETE FROM sucesos WHERE id = ?', [$suceso]);
        }
        $this->db->execute('DELETE FROM vinculos WHERE persona_a = ? OR persona_b = ?', [$id, $id]);
        foreach (self::RELACIONES as $tabla) {
            $this->db->execute("DELETE FROM {$tabla} WHERE persona_id = ?", [$id]);
        }
        $this->db->execute('UPDATE personas SET padre_id = NULL WHERE padre_id = ?', [$id]);
        $this->db->execute('UPDATE personas SET madre_id = NULL WHERE madre_id = ?', [$id]);
        $this->db->execute('DELETE FROM personas WHERE id = ?', [$id]);

        return $resumen;
    }

    /**
     * Moves the `actualizado_en` of the pages that lose something when she goes (her children's, the people she was
     * linked to, the organizations and colecciones she was in, the events she shared), so a search engine is told
     * to read them again. Before the deletes: it finds them through the rows that are about to go.
     */
    private function marcarCambiadas(int $id): void
    {
        $ahora = 'actualizado_en = CURRENT_TIMESTAMP';
        $this->db->execute("UPDATE personas SET {$ahora} WHERE padre_id = ? OR madre_id = ?", [$id, $id]);
        $this->db->execute(
            "UPDATE personas SET {$ahora} WHERE id IN (SELECT persona_b FROM vinculos WHERE persona_a = ?
                                                       UNION SELECT persona_a FROM vinculos WHERE persona_b = ?)",
            [$id, $id]
        );
        $this->db->execute("UPDATE organizaciones SET {$ahora} WHERE id IN (SELECT organizacion_id FROM organizacion_miembros WHERE persona_id = ?)", [$id]);
        $this->db->execute("UPDATE colecciones SET {$ahora} WHERE id IN (SELECT coleccion_id FROM coleccion_personas WHERE persona_id = ?)", [$id]);
        $this->db->execute("UPDATE sucesos SET {$ahora} WHERE id IN (SELECT suceso_id FROM suceso_participantes WHERE persona_id = ?)", [$id]);
    }

    /** @return list<int> events whose only participant is the persona */
    private function sucesosExclusivos(int $id): array
    {
        $filas = $this->db->fetchAll(
            'SELECT DISTINCT sp.suceso_id AS id FROM suceso_participantes sp
              WHERE sp.persona_id = ?
                AND NOT EXISTS (SELECT 1 FROM suceso_participantes o WHERE o.suceso_id = sp.suceso_id AND o.persona_id <> ?)
              ORDER BY sp.suceso_id',
            [$id, $id]
        );

        return array_map('intval', array_column($filas, 'id'));
    }
}
