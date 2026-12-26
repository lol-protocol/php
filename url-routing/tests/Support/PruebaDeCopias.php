<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;

/**
 * What the Copias tests share: a scratch folder with a SQLite origin, and the helpers that build databases, keys and aged copies.
 */
abstract class PruebaDeCopias extends TestCase
{
    use ConCarpetaDeCopias;

    protected function setUp(): void
    {
        $this->crearCarpeta('copias_test_');
    }

    /** A SQLite database with one persona, still open (so its WAL has not been folded into the file). */
    protected function baseSqlite(): array
    {
        $ruta = $this->dir . '/origen/g.sqlite';
        $db = new Database('sqlite:' . $ruta);
        $db->ejecutar('CREATE TABLE personas (id INTEGER PRIMARY KEY, nombres TEXT)');
        $db->ejecutar("INSERT INTO personas (id, nombres) VALUES (1, 'Rosa Elena')");

        return [$db, $ruta];
    }

    // --- PostgreSQL, with the real pg_dump ------------------------------------------------------

    protected function postgres(): array
    {
        $dsn = (string)getenv('TEST_PG_DSN');
        if ($dsn === '' || trim((string)shell_exec('command -v pg_dump pg_restore 2>/dev/null')) === '') {
            $this->markTestSkipped('needs TEST_PG_DSN and pg_dump/pg_restore on the PATH');
        }

        return [$dsn, (string)getenv('TEST_PG_USER'), (string)getenv('TEST_PG_PASSWORD')];
    }

    // --- vigilar: what a cron that stopped running never says -----------------------------------

    protected function copiaDeHace(string $sitio, int $dias, string $extension = 'sqlite', string $contenido = 'x'): string
    {
        @mkdir($this->dir . '/copias', 0777, true);
        $ruta = $this->dir . '/copias/' . $sitio . '-' . date('Y-m-d', strtotime("-{$dias} days")) . '.' . $extension;
        file_put_contents($ruta, $contenido);

        return $ruta;
    }
}
