<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Persona\Busquedas;
use App\Repositories\Genealogy\Persona\Candidatas;
use App\Repositories\Genealogy\Persona\Parentesco;
use App\Repositories\Genealogy\Persona\Resumen;
use App\Repositories\Repository;

/**
 * Every persona that leaves this class has been through Privacidad: for a
 * request that may not see living people, a living persona comes back with its
 * name, dates and place replaced, flagged `oculta`. Queries read personas from
 * $this->privacidad->personas(), never from the table, so none can forget.
 */
final class PersonaRepository extends Repository
{
    use Resumen;
    use Parentesco;
    use Busquedas;
    use Candidatas;

    /** Generations walked by ascendencia/descendencia; also a cycle guard. */
    public const MAX_GENERACIONES = 8;

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $fila = $this->db->fetchOne(
            'SELECT ' . $this->resumen() . ', '
                . $this->privacidad->siVisible($this->evento('lugar_ruta', 'nacimiento')) . " AS lugar_nacimiento,
                    p.padre_id, p.madre_id, p.grupo_id, g.apellido AS grupo_apellido
               FROM {$this->privacidad->personas()} p
               LEFT JOIN grupos g ON g.id = p.grupo_id
              WHERE p.id = ?",
            [$id]
        );

        return $fila === null ? null : self::conBooleano('oculta')($fila);
    }

    /** The persona an id that was merged away now points to (see persona_alias); null if it isn't an alias. */
    public function aliasDe(int $id): ?int
    {
        $destino = $this->db->fetchValue('SELECT persona_id FROM persona_alias WHERE id = ?', [$id]);

        return $destino === null ? null : (int)$destino;
    }

    /**
     * personas.viva as stored: true = alive, false = dead, null = deduce it from
     * the dates (see Privacidad). Null as well when there is no such persona.
     */
    public function marcaViva(int $id): ?bool
    {
        // fetchOne, not fetchValue: PostgreSQL's `false` would come back from fetchValue as "no row".
        $fila = $this->db->fetchOne('SELECT viva FROM personas WHERE id = ?', [$id]);

        return $fila === null || $fila['viva'] === null ? null : (bool)$fila['viva'];
    }

    /** Sets personas.viva (null = deduce it again). Returns whether the persona exists. */
    public function fijarViva(int $id, ?bool $viva): bool
    {
        return $this->db->execute('UPDATE personas SET viva = ? WHERE id = ?', [$viva, $id]) > 0;
    }
}
