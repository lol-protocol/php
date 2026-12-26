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
    /** Una pendiente con su bloqueo temporal: aplicado, o solo pedido. */
    protected function bloquear(Database $db, int $persona, bool $aplicado = true): void
    {
        $this->excluir($db, $persona, 'pendiente');
        $db->ejecutar(
            "INSERT INTO exclusion_bloqueo (exclusion_id, pedido_en, aplicado_en, prueba, actor) VALUES (?, '2026-01-10 10:00:00', ?, ?, ?)",
            ["e-{$persona}-pendiente", ...($aplicado ? ['2026-01-11 10:00:00', 'Cédula vista.', 'revisor'] : [null, null, null])]
        );
    }

    protected function excluir(Database $db, int $persona, string $estado = 'activa'): void
    {
        $prueba = in_array($estado, ['activa', 'revocada'], true) ? 'Cédula vista.' : null;
        $razon = $estado === 'rechazada' ? 'otra' : null;
        $db->ejecutar(
            'INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)'
            . " VALUES (?, ?, 'persona', 'otro', ?, ?, ?, '2026-01-10 10:00:00', '2026-01-10 10:00:00')",
            ["e-{$persona}-{$estado}", $persona, $prueba, $razon, $estado]
        );
    }
}
