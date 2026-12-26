<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas de FusionGrupoRepository. Las fusiones escriben: cada prueba tiene su propia base sembrada.
 */
abstract class PruebaDeFusionGrupoRepository extends TestCase
{
    use EnCadaMotor;

    protected const GARCIA = 582317;
    protected const HERNANDEZ = 582318;
    protected const DUPLICADO = 582399;
    protected const ALIAS_VIEJO = 582398;
    protected const PERSONA_DEL_DUPLICADO = 6128473191;

    /** The demo plus a second «Garcia» (no accent) that has a person, an origin and an older alias. */
    protected function conDuplicado(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO grupos (id, apellido, origen, descripcion) VALUES (?, 'Garcia', 'mx', 'Escrito sin tilde.')", [self::DUPLICADO]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, grupo_id) VALUES (?, 'Ana', 'Garcia', ?)", [self::PERSONA_DEL_DUPLICADO, self::DUPLICADO]);
        $db->ejecutar('INSERT INTO grupo_alias (id, grupo_id) VALUES (?, ?)', [self::ALIAS_VIEJO, self::DUPLICADO]);

        return $db;
    }
}
