<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;

/**
 * Una exclusión escrita directo en la tabla, en el estado que se pida, con lo que ese estado exige (la prueba de una
 * activa o revocada, la razón de una rechazada). Para las pruebas que miran qué hace la visibilidad con ella, no el
 * repositorio: ese se prueba por su cuenta (ExclusionRepositoryTest).
 */
trait ConExclusiones
{
    protected function excluir(Database $db, int $persona, string $estado = 'activa'): void
    {
        $prueba = in_array($estado, ['activa', 'revocada'], true) ? 'Cédula vista.' : null;
        $razon = $estado === 'rechazada' ? 'otra' : null;
        $db->execute(
            'INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)'
            . " VALUES (?, ?, 'persona', 'otro', ?, ?, ?, '2026-01-10 10:00:00', '2026-01-10 10:00:00')",
            ["e-{$persona}-{$estado}", $persona, $prueba, $razon, $estado]
        );
    }
}
