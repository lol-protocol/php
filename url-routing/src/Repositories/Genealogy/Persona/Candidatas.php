<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Persona;

/**
 * The personas the owner can add to a collection.
 *
 * Part of App\Repositories\Genealogy\PersonaRepository (its constants and state): it only holds the method.
 */
trait Candidatas
{
    /**
     * Those whose name contains $texto and are not in the collection; with no text, those in no collection at all.
     *
     * @return list<array<string, mixed>>
     */
    public function paraAgregar(int $coleccionId, string $texto, int $limit): array
    {
        $suelta = 'NOT EXISTS (SELECT 1 FROM coleccion_personas cp WHERE cp.persona_id = p.id';
        [$cuales, $valores] = $texto === ''
            ? ["{$suelta})", []]
            : [self::contiene("p.nombres || ' ' || p.apellidos") . " AND {$suelta} AND cp.coleccion_id = ?)", [self::patron($texto), $coleccionId]];

        return array_map(self::conBooleano('oculta'), $this->db->fetchAll(
            'SELECT ' . $this->resumen() . " FROM {$this->privacidad->personas()} p WHERE {$cuales} ORDER BY p.apellidos, p.nombres, p.id" . self::page($limit),
            $valores
        ));
    }
}
