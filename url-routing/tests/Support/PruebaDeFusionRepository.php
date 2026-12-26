<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas de FusionRepository: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeFusionRepository extends TestCase
{
    use EnCadaMotor;
    use ConExclusiones;

    protected const JUAN = 6128473105;
    protected const ELENA = 6128473107;
    protected const CARLOS = 6128473108;
    protected const MANUEL = 6128473110;
    protected const DUPLICADO = 6128473190;
    protected const HIJO_DEL_DUPLICADO = 6128473191;
    protected const ALIAS_VIEJO = 6128473192;

    /** The demo plus a second Juan that carries a bit of everything. */
    protected function conDuplicado(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, sexo, grupo_id, viva) VALUES (?, 'Juan', 'García', 'M', 582317, FALSE)", [self::DUPLICADO]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, padre_id) VALUES (?, 'Pedro', 'García', ?)", [self::HIJO_DEL_DUPLICADO, self::DUPLICADO]);
        $db->ejecutar("INSERT INTO vinculos (persona_a, persona_b, tipo) VALUES (?, ?, 'otro'), (?, ?, 'conyuge')", [self::DUPLICADO, self::MANUEL, self::ELENA, self::DUPLICADO]);
        Siembra::participa($db, 412000001, self::DUPLICADO, 'testigo');
        $db->ejecutar("INSERT INTO organizacion_miembros (organizacion_id, persona_id, rol, desde) VALUES (10232, ?, 'feligrés', '1925-02-21')", [self::DUPLICADO]);
        $db->ejecutar('INSERT INTO coleccion_personas (coleccion_id, persona_id) VALUES (1048293, ?)', [self::DUPLICADO]);
        $db->ejecutar('INSERT INTO persona_alias (id, persona_id) VALUES (?, ?)', [self::ALIAS_VIEJO, self::DUPLICADO]);

        return $db;
    }
}
