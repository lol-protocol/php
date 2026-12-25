<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Persona;

/**
 * Her chronology, the search by name and what a user contributed.
 *
 * Part of App\Repositories\Genealogy\PersonaRepository (its constants and state): it only holds the methods.
 */
trait Busquedas
{
    /**
     * The persona's events in date order. An event with a living participant
     * is left out (see Privacidad::sucesos()).
     *
     * @return list<array>
     */
    public function cronologia(int $id): array
    {
        return $this->db->fetchAll(
            "SELECT s.id, s.tipo, {$this->privacidad->sqlFecha('s.fecha')} AS fecha, s.descripcion, sp.rol, s.lugar_ruta, l.nombre AS lugar_nombre
               FROM suceso_participantes sp
               JOIN {$this->privacidad->sucesos()} s ON s.id = sp.suceso_id
               LEFT JOIN lugares l ON l.ruta = s.lugar_ruta
              WHERE sp.persona_id = ?
              ORDER BY s.fecha, s.id",
            [$id]
        );
    }

    /**
     * Living people never turn up here: matching them by name, even with their
     * name hidden in the result, would let anyone test whether a given living
     * person exists.
     *
     * @return list<array>
     */
    public function buscar(string $texto, int $limit = 50, int $offset = 0): array
    {
        // The page is picked on the real table, in the order of personas_orden_idx and asking whether each
        // persona may be seen only for the rows it reaches, and only then are those rows masked and
        // described. Going through personas() for every row, as this did, computed `oculta` for the whole
        // catalog before it could sort and cut: 1.1 s with 20,000 personas on SQLite and 4.6 s on PostgreSQL,
        // growing with the catalog. What a visitor sees is the same: a hidden persona is not in a search,
        // and the ones that are have the same names the real table has.
        $privacidad = $this->privacidad->porFila();

        return array_map(self::conBooleano('oculta'), $this->db->fetchAll(
            'SELECT ' . $this->resumen() . "
               FROM {$privacidad->personas()} p
              WHERE p.id IN (SELECT q.id FROM personas q
                              WHERE " . self::contiene("q.nombres || ' ' || q.apellidos") . '
                                AND ' . $privacidad->sqlVisible('q') . $this->sinRetiradas('persona', 'q.id') . '
                              ORDER BY q.apellidos, q.nombres, q.id' . self::page($limit, $offset) . ')
              ORDER BY p.apellidos, p.nombres, p.id',
            [self::patron($texto)]
        ));
    }

    /** @return list<array> personas contributed by a user */
    public function aportadasPor(int $usuarioId): array
    {
        return array_map(self::conBooleano('oculta'), $this->db->fetchAll(
            'SELECT ' . $this->resumen() . "
               FROM {$this->privacidad->personas()} p
              WHERE p.aportado_por = ? ORDER BY p.creado_en DESC, p.id",
            [$usuarioId]
        ));
    }
}
