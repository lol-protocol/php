<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;

/** Filas que muchas pruebas siembran igual. */
final class Siembra
{
    /** A visitor can see her: born in 1850, which is old enough, and in a public tree. */
    public static function naceEn1850(Database $db, int $persona): void
    {
        $suceso = (int)$db->valor('SELECT COALESCE(MAX(id), 0) + 1 FROM sucesos');
        $db->ejecutar("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')", [$suceso]);
        self::participa($db, $suceso, $persona);
        self::enArbolPublico($db, $persona);
    }

    /**
     * Somebody decided to publish them (with none given, everyone in no tree): a persona in no public tree is hidden,
     * whatever her dates say.
     */
    public static function enArbolPublico(Database $db, int ...$personas): void
    {
        $db->ejecutar("INSERT INTO usuarios (id, email, nombre) SELECT 990, 'siembra@example.com', 'Siembra' WHERE NOT EXISTS (SELECT 1 FROM usuarios WHERE id = 990)");
        $db->ejecutar("INSERT INTO colecciones (id, nombre, usuario_id, publica) SELECT 9999990, 'Sembradas', 990, TRUE WHERE NOT EXISTS (SELECT 1 FROM colecciones WHERE id = 9999990)");
        if ($personas === []) {
            $db->ejecutar('INSERT INTO coleccion_personas (coleccion_id, persona_id) SELECT 9999990, p.id FROM personas p WHERE NOT EXISTS (SELECT 1 FROM coleccion_personas cp WHERE cp.persona_id = p.id)');
        }
        foreach ($personas as $persona) {
            $db->ejecutar('INSERT INTO coleccion_personas (coleccion_id, persona_id) VALUES (9999990, ?)', [$persona]);
        }
    }

    public static function participa(Database $db, int $suceso, int $persona, string $rol = 'principal'): void
    {
        $db->ejecutar('INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, ?)', [$suceso, $persona, $rol]);
    }
}
