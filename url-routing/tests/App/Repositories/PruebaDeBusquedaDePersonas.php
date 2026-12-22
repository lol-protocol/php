<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas de la búsqueda de personas: un catálogo de 60 personas con vivas, privadas y retiradas, en cada motor, y lo que un visitante debe ver de él. */
abstract class PruebaDeBusquedaDePersonas extends TestCase
{
    protected const PERSONAS = 60;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected static function hoy(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-10-09');
    }

    /**
     * What is true of persona $i by construction (1..60), written out here and not asked of the code:
     *  - i % 4 == 0: born in 1850, no death: visible;
     *  - i % 4 == 1: born in 1950, no death: presumed alive, hidden;
     *  - i % 4 == 2: born in 1950, with her own death: visible;
     *  - i % 4 == 3: born in 1850, only in a private collection: hidden;
     * and the marks that override the deduction: persona 5 (alive by her birth) is marked dead, persona 8
     * (visible) is marked alive, and persona 7 (private) is also in a public collection, so visible.
     *
     * @return array{nombres: string, apellidos: string, visible: bool}
     */
    protected static function persona(int $i): array
    {
        $viva = match (true) {
            $i === 5 => false,
            $i === 8 => true,
            default => $i % 4 === 1,
        };
        $privada = $i % 4 === 3 && $i !== 7;

        return [
            'nombres' => 'Nombre' . str_pad((string)$i, 3, '0', STR_PAD_LEFT),
            'apellidos' => 'Apellido' . str_pad((string)($i % 5 + 1), 2, '0', STR_PAD_LEFT),
            'visible' => !$viva && !$privada,
        ];
    }

    protected static function idDe(int $i): int
    {
        return 1_000_000_000 + $i;
    }

    protected function catalogo(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->execute("INSERT INTO usuarios (id, email, nombre) VALUES (1, 'u@x.org', 'U')");
        $db->execute("INSERT INTO colecciones (id, nombre, usuario_id, publica) VALUES (1000001, 'Privada', 1, FALSE)");
        $db->execute("INSERT INTO colecciones (id, nombre, usuario_id, publica) VALUES (1000002, 'Publica', 1, TRUE)");

        for ($i = 1; $i <= self::PERSONAS; $i++) {
            $p = self::persona($i);
            $db->execute('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)', [self::idDe($i), $p['nombres'], $p['apellidos']]);
            $nacimiento = $i % 4 === 0 || $i % 4 === 3 ? '1850-05-05' : '1950-05-05';
            $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', ?)", [100_000_000 + $i, $nacimiento]);
            $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [100_000_000 + $i, self::idDe($i)]);
            if ($i % 4 === 2) {
                $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'defuncion', '2001-01-01')", [300_000_000 + $i]);
                $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [300_000_000 + $i, self::idDe($i)]);
            }
            if ($i % 4 === 3) {
                $db->execute('INSERT INTO coleccion_personas (coleccion_id, persona_id) VALUES (1000001, ?)', [self::idDe($i)]);
            }
        }
        $db->execute('INSERT INTO coleccion_personas (coleccion_id, persona_id) VALUES (1000002, ?)', [self::idDe(7)]);
        $db->execute('UPDATE personas SET viva = FALSE WHERE id = ?', [self::idDe(5)]);
        $db->execute('UPDATE personas SET viva = TRUE WHERE id = ?', [self::idDe(8)]);

        return $db;
    }

    /**
     * The ids a search for $texto must give, in order: the visible personas whose name contains it,
     * by apellidos, nombres and id.
     *
     * @return list<int>
     */
    protected static function esperados(string $texto): array
    {
        $filas = [];
        for ($i = 1; $i <= self::PERSONAS; $i++) {
            $p = self::persona($i);
            if ($p['visible'] && str_contains(strtolower($p['nombres'] . ' ' . $p['apellidos']), strtolower($texto))) {
                $filas[] = [$p['apellidos'], $p['nombres'], self::idDe($i)];
            }
        }
        usort($filas, static fn(array $a, array $b): int => $a <=> $b);

        return array_column($filas, 2);
    }

    /** @return list<int> */
    protected static function ids(array $rows): array
    {
        return array_map(static fn(array $r): int => (int)$r['id'], $rows);
    }

    /** @return array<string, array{string, int, int}> */
    public static function paginas(): array
    {
        $casos = [];
        foreach (['', 'nombre0', 'apellido03', 'NOMBRE01', 'zzz'] as $texto) {
            foreach ([[5, 0], [5, 5], [7, 3], [50, 0], [3, 100], [1, 0]] as [$limite, $desplazamiento]) {
                $casos["'{$texto}' limite {$limite} desde {$desplazamiento}"] = [$texto, $limite, $desplazamiento];
            }
        }

        return $casos;
    }
}
