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
    use MarcaDePaginas;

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
        $participaciones = $this->contar('FROM suceso_participantes WHERE persona_id = ?', [$id]);

        $enlacesARegistros = 0;
        foreach ($exclusivos as $suceso) {
            $enlacesARegistros += $this->contar('FROM registro_sucesos WHERE suceso_id = ?', [$suceso]);
        }

        $resumen = [
            'sucesos_que_se_borran' => count($exclusivos),
            'sucesos_compartidos_que_se_conservan' => $participaciones - count($exclusivos),
            'enlaces_a_registros_que_se_quitan' => $enlacesARegistros,
            'vinculos' => $this->contar('FROM vinculos WHERE persona_a = ? OR persona_b = ?', [$id, $id]),
            'hijos_que_pierden_el_enlace' => $this->contar('FROM personas WHERE padre_id = ? OR madre_id = ?', [$id, $id]),
        ];
        foreach (self::RELACIONES as $tabla) {
            $resumen[$tabla] = $this->contar("FROM {$tabla} WHERE persona_id = ?", [$id]);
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

        $this->db->ejecutar('DELETE FROM suceso_participantes WHERE persona_id = ?', [$id]);
        foreach ($exclusivos as $suceso) {
            $this->db->ejecutar('DELETE FROM registro_sucesos WHERE suceso_id = ?', [$suceso]);
            $this->db->ejecutar('DELETE FROM sucesos WHERE id = ?', [$suceso]);
        }
        $this->db->ejecutar('DELETE FROM vinculos WHERE persona_a = ? OR persona_b = ?', [$id, $id]);
        foreach (self::RELACIONES as $tabla) {
            $this->db->ejecutar("DELETE FROM {$tabla} WHERE persona_id = ?", [$id]);
        }
        $this->db->ejecutar('UPDATE personas SET padre_id = NULL WHERE padre_id = ?', [$id]);
        $this->db->ejecutar('UPDATE personas SET madre_id = NULL WHERE madre_id = ?', [$id]);
        $this->db->ejecutar('DELETE FROM personas WHERE id = ?', [$id]);

        return $resumen;
    }

    /** @return list<int> events whose only participant is the persona */
    private function sucesosExclusivos(int $id): array
    {
        $filas = $this->db->filas(
            'SELECT DISTINCT sp.suceso_id AS id FROM suceso_participantes sp
              WHERE sp.persona_id = ?
                AND NOT EXISTS (SELECT 1 FROM suceso_participantes o WHERE o.suceso_id = sp.suceso_id AND o.persona_id <> ?)
              ORDER BY sp.suceso_id',
            [$id, $id]
        );

        return array_map('intval', array_column($filas, 'id'));
    }
}
