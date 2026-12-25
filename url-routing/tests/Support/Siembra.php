<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;

/** Filas que muchas pruebas siembran igual. */
final class Siembra
{
    /** A birth of 1850: old enough for a visitor to see her, whom nothing else dates. */
    public static function naceEn1850(Database $db, int $persona): void
    {
        $suceso = (int)$db->fetchValue('SELECT COALESCE(MAX(id), 0) + 1 FROM sucesos');
        $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')", [$suceso]);
        self::participa($db, $suceso, $persona);
    }

    public static function participa(Database $db, int $suceso, int $persona, string $rol = 'principal'): void
    {
        $db->execute('INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, ?)', [$suceso, $persona, $rol]);
    }
}
