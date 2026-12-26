<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Datos\Database;
use App\Support\Privacidad;
use Tests\Support\PruebaDePrivacidad;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas del nacimiento oculto: un catálogo en el que el nacimiento de la persona queda oculto por alguien que vive. */
abstract class PruebaDeNacimientoOculto extends PruebaDePrivacidad
{
    /**
     * Nina died as a child. Her birth names Rosa, who lives, as her mother, so the event is
     * hidden (see Privacidad::sucesos()): its day and its place would point at Rosa. The
     * year is Nina's own, though, and she is long dead, so that is what her page keeps.
     */
    protected function conNacimientoOculto(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, grupo_id) VALUES (6128479200, 'Nina', 'Fallecida', 582317)");
        $this->suceso($db, 412999200, 'nacimiento', '1950-03-02', [6128479200]);
        $db->ejecutar("UPDATE sucesos SET lugar_ruta = 'mx/jal/gdl' WHERE id = 412999200");
        $this->participa($db, 412999200, self::ROSA, 'madre');
        $this->suceso($db, 412999201, 'defuncion', '1960-01-01', [6128479200]);
        $db->ejecutar("UPDATE sucesos SET lugar_ruta = 'mx/jal/gdl' WHERE id = 412999201");
        $db->ejecutar('INSERT INTO coleccion_personas (coleccion_id, persona_id) VALUES (1048293, 6128479200)');

        return $db;
    }
}
