<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;

/**
 * Lo común de las pruebas de DatabaseTransacciones: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeTransacciones extends PruebaDeDatabase
{
    // --- nested transactions ------------------------------------------------------------------------

    protected function grupos(Database $db): array
    {
        return array_map('intval', array_column($db->fetchAll('SELECT id FROM grupos ORDER BY id'), 'id'));
    }

    protected function grupo(Database $db, int $id): void
    {
        $db->execute('INSERT INTO grupos (id, apellido) VALUES (?, ?)', [$id, "Apellido {$id}"]);
    }
}
