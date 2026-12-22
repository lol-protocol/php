<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Datos\Database;
use App\Support\Privacidad;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas de ExclusionRepository: una persona con nombre y fecha de nacimiento (para ver si la
 * exclusión la oculta), una hora fija y los dos motores. Cada prueba parte de una base nueva en `sitio()`.
 */
abstract class PruebaDeExclusionRepository extends TestCase
{
    protected const PERSONA = 1_000_000_001;
    protected const T0 = 1_768_000_000; // 2026-01-09

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected function sitio(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->execute('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)', [self::PERSONA, 'Rosa', 'Excluible']);
        $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')", [self::PERSONA - 900_000_000]);
        $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [self::PERSONA - 900_000_000, self::PERSONA]);

        return $db;
    }

    protected function nombreVisible(Database $db): string
    {
        $persona = (new PersonaRepository($db, Privacidad::publica(new \DateTimeImmutable('2026-10-09'))))->find(self::PERSONA);
        $this->assertNotNull($persona);

        return (string)$persona['nombres'];
    }

    protected function pedir(ExclusionRepository $repo, string $id = 's-1'): void
    {
        $repo->solicitar($id, self::PERSONA, 'familiar_fallecido', 'asociacion_con_familiar', 'quien-pide', self::T0);
    }
}
