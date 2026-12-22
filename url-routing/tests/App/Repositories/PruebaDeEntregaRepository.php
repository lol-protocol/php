<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas del repositorio de entregas: una persona con su hijo, en cada motor. */
abstract class PruebaDeEntregaRepository extends TestCase
{
    protected const ELLA = 6128479601;
    protected const HIJO = 6128479602;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected function mundo(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->execute("INSERT INTO usuarios (id, email, nombre) VALUES (1, 'u@example.com', 'U')");
        $db->execute("INSERT INTO personas (id, nombres, apellidos, sexo, aportado_por) VALUES (?, 'Rosa Elena', 'Quintana Soto', 'F', 1)", [self::ELLA]);
        $db->execute("INSERT INTO personas (id, nombres, apellidos, madre_id) VALUES (?, 'Hijo', 'Secreto', ?)", [self::HIJO, self::ELLA]);
        $db->execute("INSERT INTO sucesos (id, tipo, fecha, descripcion) VALUES (412979601, 'nacimiento', '1850-03-04', 'Nació en casa')");
        $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (412979601, ?, 'principal')", [self::ELLA]);

        return $db;
    }
}
