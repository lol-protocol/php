<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Fusion\Traspaso;
use App\Repositories\Genealogy\Fusion\Validacion;
use App\Repositories\Repository;

/**
 * Merges a duplicate persona into the one that stays, in one transaction:
 * everything that pointed at the duplicate (children, links, events,
 * organizations, colecciones, older aliases, and its history: see HISTORIA) moves to the one that stays,
 * the gaps of the one that stays (parents, surname group, viva mark) are
 * filled from the duplicate, the duplicate is deleted, and its id becomes an
 * alias (persona_alias), so its URLs redirect instead of breaking.
 */
final class FusionRepository extends Repository
{
    use Traspaso;
    use Validacion;

    /** Join tables keyed by persona: table => [other key columns, other columns]. */
    private const RELACIONES = [
        'suceso_participantes' => [['suceso_id', 'rol'], []],
        'organizacion_miembros' => [['organizacion_id', 'rol'], ['desde', 'hasta']],
        'coleccion_personas' => [['coleccion_id'], []],
    ];

    /**
     * Tables that keep a persona's history under her id, with no foreign key: without this it would be left on an id that no
     * longer exists. The exclusions that reach here no longer apply (see validar()). The pedidos de retiro are apart: theirs
     * is recurso_id, with a type.
     */
    private const HISTORIA = ['exclusion', 'solicitudes_persona', 'rectificaciones_persona'];

    /**
     * What a merge would move, without changing anything.
     *
     * @return array<string, int> what => how many rows
     */
    public function resumen(int $duplicado): array
    {
        $dosVeces = [$duplicado, $duplicado];
        $resumen = [
            'hijos' => $this->contar('FROM personas WHERE padre_id = ? OR madre_id = ?', $dosVeces),
            'vinculos' => $this->contar('FROM vinculos WHERE persona_a = ? OR persona_b = ?', $dosVeces),
        ];
        foreach ([...array_keys(self::RELACIONES), ...self::HISTORIA] as $tabla) {
            $resumen[$tabla] = $this->contar("FROM {$tabla} WHERE persona_id = ?", [$duplicado]);
        }

        $resumen['pedidos_retiro'] = $this->pedidosDe('persona', $duplicado);

        return $resumen + ['alias' => $this->contar('FROM persona_alias WHERE persona_id = ?', [$duplicado])];
    }

    /** @throws \DomainException when the two can't be the same person (see validar()) */
    public function fusionar(int $duplicado, int $vigente): void
    {
        $this->db->transaccion(function () use ($duplicado, $vigente): void {
            $this->validar($duplicado, $vigente);

            $this->completar('personas', ['padre_id', 'madre_id', 'grupo_id', 'viva'], $duplicado, $vigente);
            $this->reapuntar('personas', 'padre_id', $duplicado, $vigente, fechar: true);
            $this->reapuntar('personas', 'madre_id', $duplicado, $vigente, fechar: true);

            // A link both had (spouse of the same person) is kept once; a symmetric
            // one counts in either order, (Juan, Elena) is (Elena, Juan).
            $this->db->ejecutar(
                'INSERT INTO vinculos (persona_a, persona_b, tipo)
                 SELECT n.a, n.b, n.tipo FROM (
                        SELECT CASE WHEN persona_a = ? THEN CAST(? AS BIGINT) ELSE persona_a END AS a,
                               CASE WHEN persona_b = ? THEN CAST(? AS BIGINT) ELSE persona_b END AS b, tipo
                          FROM vinculos WHERE persona_a = ? OR persona_b = ?) n
                  WHERE NOT EXISTS (SELECT 1 FROM vinculos w WHERE w.tipo = n.tipo
                           AND ((w.persona_a = n.a AND w.persona_b = n.b)
                             OR (n.tipo IN (\'conyuge\', \'otro\') AND w.persona_a = n.b AND w.persona_b = n.a)))',
                [$duplicado, $vigente, $duplicado, $vigente, $duplicado, $duplicado]
            );
            $this->db->ejecutar('DELETE FROM vinculos WHERE persona_a = ? OR persona_b = ?', [$duplicado, $duplicado]);

            foreach (self::RELACIONES as $tabla => [$clave, $otras]) {
                $this->mover($tabla, $clave, $otras, $duplicado, $vigente);
            }

            foreach (self::HISTORIA as $tabla) {
                $this->reapuntar($tabla, 'persona_id', $duplicado, $vigente);
            }
            $this->reapuntarPedidos('persona', $duplicado, $vigente);
            $this->dejarComoAlias('personas', 'persona_alias', 'persona_id', $duplicado, $vigente);
        });
    }
}
