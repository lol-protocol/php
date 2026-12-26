<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\EnCadaMotor;
use Tests\Support\Siembra;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas del repositorio de entregas: una persona con su hijo, en cada motor. */
abstract class PruebaDeEntregaRepository extends TestCase
{
    use EnCadaMotor;

    protected const ELLA = 6128479601;
    protected const HIJO = 6128479602;

    protected function mundo(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->ejecutar("INSERT INTO usuarios (id, email, nombre) VALUES (1, 'u@example.com', 'U')");
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, sexo, aportado_por) VALUES (?, 'Rosa Elena', 'Quintana Soto', 'F', 1)", [self::ELLA]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, madre_id) VALUES (?, 'Hijo', 'Secreto', ?)", [self::HIJO, self::ELLA]);
        $db->ejecutar("INSERT INTO sucesos (id, tipo, fecha, descripcion) VALUES (412979601, 'nacimiento', '1850-03-04', 'Nació en casa')");
        Siembra::participa($db, 412979601, self::ELLA);

        return $db;
    }
}
