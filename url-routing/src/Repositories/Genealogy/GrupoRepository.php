<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Repository;
use App\Support\Privacidad;

final class GrupoRepository extends Repository
{
    /**
     * SQL: the personas (aliased p, from personas()) whose REAL grupo_id is $grupo, a column or a `?`, picked on the
     * real table. personas() masks grupo_id for a hidden persona, so a filter on its column alone leaves the database
     * to work out `oculta` for the whole catalog before it can tell who is in the group; this picks the group's
     * members first and personas() masks only those, as PersonaRepository::buscar() does. It never replaces
     * `p.grupo_id = $grupo`, which stays in every query: that is what leaves the hidden ones out.
     */
    private static function delGrupo(string $grupo): string
    {
        return "p.id IN (SELECT q.id FROM personas q WHERE q.grupo_id = {$grupo})";
    }

    /**
     * A living persona's surname group is hidden (see Privacidad::personas()),
     * so living people count in no group, appear in no group's network and
     * weigh in no group's birthplaces.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT g.id, g.apellido, {$this->privacidad->sqlTexto('g', 'origen')} AS origen, {$this->privacidad->sqlTexto('g', 'descripcion')} AS descripcion,
                    (SELECT COUNT(*) FROM {$this->privacidad->personas()} p WHERE " . self::delGrupo('g.id') . " AND p.grupo_id = g.id) AS total_personas
               FROM grupos g WHERE g.id = ?",
            [$id]
        );
    }

    /** The grupo an id that was merged away now points to (see grupo_alias); null if it isn't an alias. */
    public function aliasDe(int $id): ?int
    {
        $destino = $this->db->fetchValue('SELECT grupo_id FROM grupo_alias WHERE id = ?', [$id]);

        return $destino === null ? null : (int)$destino;
    }

    /** @return list<array> the surname's personas with parent ids (its family network) */
    public function red(int $id): array
    {
        return $this->db->fetchAll(
            "SELECT p.id, p.nombres, p.apellidos, p.sexo, p.padre_id, p.madre_id
               FROM {$this->privacidad->personas()} p WHERE " . self::delGrupo('?') . " AND p.grupo_id = ?
              ORDER BY p.apellidos, p.nombres, p.id",
            [$id, $id]
        );
    }

    /**
     * Where the surname's bearers were born, counted per place. A birth with a
     * living participant counts nowhere (see Privacidad::sucesos()).
     *
     * @return list<array{lugar_ruta: string, lugar_nombre: string, total: int}>
     */
    public function dispersion(int $id): array
    {
        return array_map(static fn(array $fila): array => [
            'lugar_ruta' => (string)$fila['lugar_ruta'],
            'lugar_nombre' => (string)$fila['lugar_nombre'],
            'total' => (int)$fila['total'],
        ], $this->db->fetchAll(
            "SELECT s.lugar_ruta, l.nombre AS lugar_nombre, COUNT(DISTINCT p.id) AS total
               FROM {$this->privacidad->personas()} p
               JOIN suceso_participantes sp ON sp.persona_id = p.id AND sp.rol = '" . Privacidad::ROL_PRINCIPAL . "'
               JOIN {$this->privacidad->sucesos()} s ON s.id = sp.suceso_id AND s.tipo = 'nacimiento'
               JOIN lugares l ON l.ruta = s.lugar_ruta
              WHERE " . self::delGrupo('?') . " AND p.grupo_id = ?
              GROUP BY s.lugar_ruta, l.nombre
              ORDER BY total DESC, s.lugar_ruta",
            [$id, $id]
        ));
    }

    /** @return list<array> */
    public function buscar(string $texto, int $limit = 50, int $offset = 0): array
    {
        return $this->filasQueContienen(
            'SELECT id, apellido FROM grupos',
            'apellido',
            $texto,
            $this->sinRetiradas('grupo', 'grupos.id'),
            'apellido, id',
            $limit,
            $offset
        );
    }
}
