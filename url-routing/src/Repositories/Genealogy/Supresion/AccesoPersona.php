<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

use App\Repositories\Repository;

/**
 * Everything the site holds about a persona, for her to read (the "acceso" right). Relatives appear as counts and
 * nothing else: their names are their own data. Part of SupresionRepository.
 */
final class AccesoPersona extends Repository
{
    /**
     * @return array<string, mixed>|null null when there is no such persona
     */
    public function de(int $id): ?array
    {
        $persona = $this->db->fetchOne('SELECT * FROM personas WHERE id = ?', [$id]);
        if ($persona === null) {
            return null;
        }

        $familiares = $this->familiares($persona, $id);
        $pertenencias = new Pertenencias($this->db, $this->privacidad);
        unset($persona['padre_id'], $persona['madre_id']);

        return [
            'persona' => $persona,
            'familiares' => $familiares,
            'sucesos' => $this->sucesos($id),
            'registros' => $this->registros($id),
            'colecciones' => $pertenencias->colecciones($id),
            'organizaciones' => $pertenencias->organizaciones($id),
            'ids_que_redirigen_a_ella' => $pertenencias->idsQueRedirigen($id),
            // Not who asked nor what they wrote: that is the requester's data, not hers.
            'pedidos_de_retiro' => $this->db->fetchAll(
                "SELECT id, motivo, estado, creado_en FROM pedidos_retiro WHERE tipo = 'persona' AND recurso_id = ? ORDER BY id",
                [$id]
            ),
            // Which fields were corrected and when, never the values (see SupresionRepository::rectificar()).
            'correcciones' => $this->db->fetchAll(
                'SELECT id, corregida_en, que, pedido_id FROM rectificaciones_persona WHERE persona_id = ? ORDER BY id',
                [$id]
            ),
        ];
    }

    /**
     * Whether a visitor is shown the persona as hidden (alive, private or withdrawn): the same condition every page uses.
     */
    public function oculta(int $id): bool
    {
        return (bool)$this->db->fetchValue(
            'SELECT CASE WHEN ' . $this->privacidad->sqlOculta('p') . ' THEN 1 ELSE 0 END FROM personas p WHERE p.id = ?',
            [$id]
        );
    }

    /**
     * @param array<string, mixed> $persona
     * @return array{padre: bool, madre: bool, hijos: int, otros_vinculos: int}
     */
    private function familiares(array $persona, int $id): array
    {
        return [
            'padre' => $persona['padre_id'] !== null,
            'madre' => $persona['madre_id'] !== null,
            'hijos' => (int)$this->db->fetchValue('SELECT COUNT(*) FROM personas WHERE padre_id = ? OR madre_id = ?', [$id, $id]),
            'otros_vinculos' => (int)$this->db->fetchValue('SELECT COUNT(*) FROM vinculos WHERE persona_a = ? OR persona_b = ?', [$id, $id]),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function sucesos(int $id): array
    {
        return $this->db->fetchAll(
            'SELECT s.id, s.tipo, s.fecha, s.lugar_ruta, s.descripcion, sp.rol
               FROM suceso_participantes sp JOIN sucesos s ON s.id = sp.suceso_id
              WHERE sp.persona_id = ? ORDER BY s.fecha, s.id',
            [$id]
        );
    }

    /** @return list<array<string, mixed>> */
    private function registros(int $id): array
    {
        return $this->db->fetchAll(
            'SELECT DISTINCT r.id, r.titulo, r.tipo, r.fecha, r.fuente
               FROM registros r
               JOIN registro_sucesos rs ON rs.registro_id = r.id
               JOIN suceso_participantes sp ON sp.suceso_id = rs.suceso_id
              WHERE sp.persona_id = ? ORDER BY r.fecha, r.id',
            [$id]
        );
    }
}
