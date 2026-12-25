<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Repository;

final class SucesoRepository extends Repository
{
    /**
     * An event with a living participant is null here, as if it did not exist (see Privacidad::sucesos()).
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT s.id, s.tipo, {$this->privacidad->sqlFecha('s.fecha')} AS fecha, s.descripcion, s.lugar_ruta, l.nombre AS lugar_nombre
               FROM {$this->privacidad->sucesos()} s LEFT JOIN lugares l ON l.ruta = s.lugar_ruta
              WHERE s.id = ?",
            [$id]
        );
    }

    /** @return list<array> */
    public function participantes(int $id): array
    {
        return $this->db->fetchAll(
            "SELECT sp.rol, p.id, p.nombres, p.apellidos
               FROM suceso_participantes sp JOIN {$this->privacidad->personas()} p ON p.id = sp.persona_id
              WHERE sp.suceso_id = ?
              ORDER BY sp.rol, p.oculta, p.apellidos, p.nombres, p.id",
            [$id]
        );
    }

    /** @return list<array> records that document this event, except those hidden by Privacidad::registros() */
    public function registros(int $id): array
    {
        return $this->db->fetchAll(
            "SELECT r.id, r.titulo, r.tipo, {$this->privacidad->sqlFecha('r.fecha')} AS fecha
               FROM registro_sucesos rs JOIN {$this->privacidad->registros()} r ON r.id = rs.registro_id
              WHERE rs.suceso_id = ?
              ORDER BY r.fecha, r.id",
            [$id]
        );
    }

    /** @return list<array> */
    public function buscar(string $texto, int $limit = 50, int $offset = 0): array
    {
        return $this->filasQueContienen(
            "SELECT s.id, s.tipo, {$this->privacidad->sqlFecha('s.fecha')} AS fecha, l.nombre AS lugar_nombre
               FROM {$this->privacidad->sucesos()} s LEFT JOIN lugares l ON l.ruta = s.lugar_ruta",
            "s.tipo || ' ' || COALESCE(s.descripcion, '') || ' ' || COALESCE(l.nombre, '')",
            $texto,
            $this->sinRetiradas('suceso', 's.id'),
            's.fecha, s.id',
            $limit,
            $offset
        );
    }
}
