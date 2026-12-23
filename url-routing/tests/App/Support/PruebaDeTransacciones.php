<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use Tests\Support\PruebaDeDatabase;

/** Lo común de las pruebas de las transacciones anidadas: una tabla de grupos y cómo leerla y escribirla. */
abstract class PruebaDeTransacciones extends PruebaDeDatabase
{
    protected function grupos(Database $db): array
    {
        return array_map('intval', array_column($db->fetchAll('SELECT id FROM grupos ORDER BY id'), 'id'));
    }

    protected function grupo(Database $db, int $id): void
    {
        $db->execute('INSERT INTO grupos (id, apellido) VALUES (?, ?)', [$id, "Apellido {$id}"]);
    }
}
