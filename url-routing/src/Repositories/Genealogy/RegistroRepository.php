<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Repository;

final class RegistroRepository extends Repository
{
    /**
     * A record that documents an event with a living participant is null here,
     * as if it did not exist: its title and source usually name the person
     * (see Privacidad::registros()).
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT r.id, r.titulo, r.tipo, {$this->privacidad->sqlFecha('r.fecha')} AS fecha, r.fuente, r.url,
                    r.lugar_ruta, l.nombre AS lugar_nombre,
                    r.organizacion_id, o.nombre AS organizacion_nombre
               FROM {$this->privacidad->registros()} r
               LEFT JOIN lugares l ON l.ruta = r.lugar_ruta
               LEFT JOIN organizaciones o ON o.id = r.organizacion_id
              WHERE r.id = ?",
            [$id]
        );
    }

    /** @return list<array> events this record documents */
    public function sucesos(int $id): array
    {
        return $this->db->fetchAll(
            "SELECT s.id, s.tipo, {$this->privacidad->sqlFecha('s.fecha')} AS fecha
               FROM registro_sucesos rs JOIN {$this->privacidad->sucesos()} s ON s.id = rs.suceso_id
              WHERE rs.registro_id = ?
              ORDER BY s.fecha, s.id",
            [$id]
        );
    }

    /** @return list<array> */
    public function aportadosPor(int $usuarioId): array
    {
        return $this->db->fetchAll(
            "SELECT r.id, r.titulo, r.tipo, {$this->privacidad->sqlFecha('r.fecha')} AS fecha FROM {$this->privacidad->registros()} r
              WHERE r.aportado_por = ? ORDER BY r.fecha, r.id",
            [$usuarioId]
        );
    }

    /** @return list<array> */
    public function buscar(string $texto, int $limit = 50, int $offset = 0): array
    {
        return $this->filasQueContienen(
            "SELECT r.id, r.titulo, r.tipo, {$this->privacidad->sqlFecha('r.fecha')} AS fecha FROM {$this->privacidad->registros()} r",
            'r.titulo',
            $texto,
            $this->sinRetiradas('registro', 'r.id'),
            'r.fecha, r.id',
            $limit,
            $offset
        );
    }
}
