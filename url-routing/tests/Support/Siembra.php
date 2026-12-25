<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;

/** Filas que muchas pruebas siembran igual. */
final class Siembra
{
    public static function participa(Database $db, int $suceso, int $persona, string $rol = 'principal'): void
    {
        $db->execute('INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, ?)', [$suceso, $persona, $rol]);
    }
}
