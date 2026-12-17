<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Persona;

/**
 * The columns a persona summary reads (her own birth and death, as the visitor may see them) and the row it is normalised into.
 *
 * Part of App\Repositories\Genealogy\PersonaRepository (its constants and state): it only holds the methods.
 */
trait Resumen
{
    /** The persona's own birth or death as a subquery: $campo of her earliest $tipo event, for the persona aliased p. */
    private function evento(string $campo, string $tipo): string
    {
        return $this->privacidad->sqlEventoDe('p', $tipo, $campo);
    }

    /** Birth and death come from the persona's events, the single source of truth for dates. */
    private function resumen(): string
    {
        return 'p.id, p.nombres, p.apellidos, p.sexo, p.oculta, '
            . $this->privacidad->siVisible($this->evento('fecha', 'nacimiento')) . ' AS nacimiento, '
            . $this->privacidad->siVisible($this->evento('fecha', 'defuncion')) . ' AS defuncion';
    }

    /**
     * @param array<string, mixed> $fila
     * @return array<string, mixed>
     */
    private static function normalizar(array $fila): array
    {
        // SQLite returns 0/1 where PostgreSQL returns a real boolean.
        $fila['oculta'] = (bool)$fila['oculta'];

        return $fila;
    }
}
