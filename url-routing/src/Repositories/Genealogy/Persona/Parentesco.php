<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Persona;

/**
 * Her ancestors, her descendants and the people linked to her.
 *
 * Part of App\Repositories\Genealogy\PersonaRepository (its constants and state): it only holds the methods.
 */
trait Parentesco
{
    /** @return list<array> ancestors with their generation (1 = parents) */
    public function ascendencia(int $id, int $maxGeneraciones = self::MAX_GENERACIONES): array
    {
        // The walk itself uses the real table: hidden ancestors keep their place in the tree.
        return array_map(self::conBooleano('oculta'), $this->db->fetchAll(
            'WITH RECURSIVE ancestros (id, generacion) AS (
                 SELECT p.id, 1
                   FROM personas h JOIN personas p ON p.id IN (h.padre_id, h.madre_id)
                  WHERE h.id = ?
                 UNION ALL
                 SELECT p.id, a.generacion + 1
                   FROM ancestros a
                   JOIN personas h ON h.id = a.id
                   JOIN personas p ON p.id IN (h.padre_id, h.madre_id)
                  WHERE a.generacion < ?
             )
             SELECT a.generacion, ' . $this->resumen() . "
               FROM (SELECT id, MIN(generacion) AS generacion FROM ancestros GROUP BY id) a
               JOIN {$this->privacidad->personas()} p ON p.id = a.id
              ORDER BY a.generacion, p.oculta, p.sexo DESC, p.id",
            [$id, $maxGeneraciones]
        ));
    }

    /** @return list<array> descendants with their generation (1 = children) */
    public function descendencia(int $id, int $maxGeneraciones = self::MAX_GENERACIONES): array
    {
        return array_map(self::conBooleano('oculta'), $this->db->fetchAll(
            'WITH RECURSIVE descendientes (id, generacion) AS (
                 SELECT p.id, 1 FROM personas p WHERE ? IN (p.padre_id, p.madre_id)
                 UNION ALL
                 SELECT p.id, d.generacion + 1
                   FROM descendientes d
                   JOIN personas p ON d.id IN (p.padre_id, p.madre_id)
                  WHERE d.generacion < ?
             )
             SELECT d.generacion, ' . $this->resumen() . "
               FROM (SELECT id, MIN(generacion) AS generacion FROM descendientes GROUP BY id) d
               JOIN {$this->privacidad->personas()} p ON p.id = d.id
              ORDER BY d.generacion, p.oculta, nacimiento, p.id",
            [$id, $maxGeneraciones]
        ));
    }

    /**
     * Direct relatives: parents, children, siblings (sharing at least one
     * parent) and recorded links (spouses, godparents...), in both directions.
     *
     * @return list<array> each row has a "relacion" column
     */
    public function vinculos(int $id): array
    {
        return array_map(self::conBooleano('oculta'), $this->db->fetchAll(
            'SELECT r.relacion, ' . $this->resumen() . "
               FROM (
                   SELECT 'padre' AS relacion, h.padre_id AS id FROM personas h WHERE h.id = ? AND h.padre_id IS NOT NULL
                   UNION ALL
                   SELECT 'madre', h.madre_id FROM personas h WHERE h.id = ? AND h.madre_id IS NOT NULL
                   UNION ALL
                   SELECT 'hijo', p.id FROM personas p WHERE ? IN (p.padre_id, p.madre_id)
                   UNION ALL
                   SELECT DISTINCT 'hermano', p.id
                     FROM personas h JOIN personas p
                       ON (p.padre_id = h.padre_id OR p.madre_id = h.madre_id)
                    WHERE h.id = ? AND p.id <> h.id
                   UNION ALL
                   SELECT v.tipo, v.persona_b FROM vinculos v WHERE v.persona_a = ?
                   UNION ALL
                   SELECT v.tipo, v.persona_a FROM vinculos v WHERE v.persona_b = ?
               ) r
               JOIN {$this->privacidad->personas()} p ON p.id = r.id
              ORDER BY CASE r.relacion WHEN 'padre' THEN 1 WHEN 'madre' THEN 2 WHEN 'conyuge' THEN 3
                                       WHEN 'hermano' THEN 4 WHEN 'hijo' THEN 5 ELSE 6 END,
                       p.oculta, nacimiento, p.id",
            [$id, $id, $id, $id, $id, $id]
        ));
    }
}
