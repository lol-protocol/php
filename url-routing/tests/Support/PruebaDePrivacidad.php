<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use App\Support\Privacidad;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * What the privacy tests share: the demo people (fixed ids), 'today' fixed at 2026-10-09 and the helpers that add births, deaths and events.
 */
abstract class PruebaDePrivacidad extends TestCase
{
    protected const JOSE = 6128473101;

    protected const MARIA = 6128473102;

    protected const ANTONIO = 6128473103;

    protected const CARMEN = 6128473104;

    protected const JUAN = 6128473105;

    protected const ROSA = 6128473106;

    protected const ELENA = 6128473107;

    protected const CARLOS = 6128473108;

    protected const LUCIA = 6128473109;

    protected const VIVAS = [self::JUAN, self::ROSA, self::ELENA, self::CARLOS, self::LUCIA];

    protected const FALLECIDAS = [self::JOSE, self::MARIA, self::ANTONIO, self::CARMEN];

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected static function hoy(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-10-09');
    }

    protected static function publica(?\DateTimeImmutable $hoy = null): Privacidad
    {
        return Privacidad::publica($hoy ?? self::hoy());
    }

    protected function db(string $driver): Database
    {
        return TestDatabases::seeded($driver, 'genealogy');
    }

    /** @return list<int> */
    protected static function ids(array $rows): array
    {
        return array_map(static fn(array $r): int => (int)$r['id'], $rows);
    }

    // --- helpers ------------------------------------------------------------------------------------

    protected function participa(Database $db, int $suceso, int $persona, string $rol): void
    {
        $db->execute('INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, ?)', [$suceso, $persona, $rol]);
    }

    protected function nacida(Database $db, int $id, string $fecha): void
    {
        $db->execute("INSERT INTO personas (id, nombres, apellidos) VALUES (?, 'Prueba', 'Límite')", [$id]);
        $this->suceso($db, $id - 6128000000 + 412000000 + 5000, 'nacimiento', $fecha, [$id]);
    }

    /** @param list<int> $participantes */
    protected function suceso(Database $db, int $id, string $tipo, string $fecha, array $participantes): void
    {
        $db->execute('INSERT INTO sucesos (id, tipo, fecha) VALUES (?, ?, ?)', [$id, $tipo, $fecha]);
        foreach ($participantes as $persona) {
            $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [$id, $persona]);
        }
    }
}
