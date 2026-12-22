<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas de exclusión contra el catálogo: tres personas de 1850 (un padre, su hija y una libre) en
 * cada motor, y la fecha de «hoy» de las pruebas.
 */
abstract class PruebaDeExclusionPrivacidad extends TestCase
{
    use ConExclusiones;

    protected const PADRE = 1_000_000_001;
    protected const HIJA = 1_000_000_002;
    protected const SIN_EXCLUSION = 1_000_000_003;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected static function hoy(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-10-09');
    }

    protected function catalogo(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        foreach ([self::PADRE => 'Padre', self::HIJA => 'Hija', self::SIN_EXCLUSION => 'Libre'] as $id => $nombre) {
            $db->execute('INSERT INTO personas (id, nombres, apellidos, padre_id) VALUES (?, ?, ?, ?)', [$id, $nombre, 'Excluible', $id === self::HIJA ? self::PADRE : null]);
            $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')", [$id - 900_000_000]);
            $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [$id - 900_000_000, $id]);
        }

        return $db;
    }
}
