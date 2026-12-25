<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Coleccion;

/**
 * The personas of a collection, to show and to export, and the collections of a user.
 *
 * Part of App\Repositories\Genealogy\ColeccionRepository (its constants and state): it only holds the methods.
 */
trait Miembros
{
    /**
     * Personas in the tree, with parent ids to draw it. A living persona stays
     * in the tree, hidden (see Privacidad), so the tree keeps its shape.
     *
     * @return list<array>
     */
    public function personas(int $id): array
    {
        return array_map(self::conBooleano('oculta'), $this->db->fetchAll(
            "SELECT p.id, p.nombres, p.apellidos, p.sexo, p.padre_id, p.madre_id, p.oculta
               FROM coleccion_personas cp JOIN {$this->privacidad->personas()} p ON p.id = cp.persona_id
              WHERE cp.coleccion_id = ?
              ORDER BY p.oculta, p.apellidos, p.nombres, p.id",
            [$id]
        ));
    }

    /**
     * Everything a GEDCOM export needs: personas with sex and vital dates. A
     * living persona is exported as a hidden one, with no dates or place.
     *
     * @return list<array<string, mixed>>
     */
    public function personasParaExportar(int $id): array
    {
        return array_map(self::conBooleano('oculta'), $this->db->fetchAll(
            'SELECT p.id, p.nombres, p.apellidos, p.sexo, p.padre_id, p.madre_id, p.oculta,
                    ' . $this->privacidad->siVisible($this->privacidad->sqlEventoDe('p', 'nacimiento', 'fecha')) . ' AS nacimiento,
                    ' . $this->privacidad->siVisible($this->privacidad->sqlEventoDe('p', 'nacimiento', 'lugar_nombre')) . " AS lugar_nacimiento,
                    " . $this->privacidad->siVisible($this->privacidad->sqlEventoDe('p', 'defuncion', 'fecha')) . " AS defuncion
               FROM coleccion_personas cp JOIN {$this->privacidad->personas()} p ON p.id = cp.persona_id
              WHERE cp.coleccion_id = ?
              ORDER BY p.id",
            [$id]
        ));
    }

    /** How many personas are in no tree, public or private: a visitor sees none of them (see Privacidad\Causas::sqlPrivada()). */
    public function cuantasSinArbol(): int
    {
        return (int)$this->db->fetchValue('SELECT COUNT(*) FROM personas p WHERE NOT EXISTS (SELECT 1 FROM coleccion_personas cp WHERE cp.persona_id = p.id)');
    }

    /** @return list<array> */
    public function deUsuario(int $usuarioId): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.nombre, c.publica,
                    (SELECT COUNT(*) FROM coleccion_personas cp WHERE cp.coleccion_id = c.id) AS total_personas
               FROM colecciones c WHERE c.usuario_id = ? ORDER BY c.nombre, c.id',
            [$usuarioId]
        );
    }
}
