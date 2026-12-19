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
    protected string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/copias_test_' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/origen', 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/{,*/}{*,.parcial}', GLOB_BRACE) ?: [] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        foreach (['/copias', '/origen', ''] as $sub) {
            @rmdir($this->dir . $sub);
        }
    }

    /** A SQLite database with one persona, still open (so its WAL has not been folded into the file). */
    protected function baseSqlite(): array
    {
        $ruta = $this->dir . '/origen/g.sqlite';
        $db = new Database('sqlite:' . $ruta);
        $db->execute('CREATE TABLE personas (id INTEGER PRIMARY KEY, nombres TEXT)');
        $db->execute("INSERT INTO personas (id, nombres) VALUES (1, 'Rosa Elena')");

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

    // --- encrypted, with the real age -----------------------------------------------------------

    /** @return array{string, string} [public key, path of the file holding the private one]; skips the test without age */
    protected function clavesAge(): array
    {
        if (trim((string)shell_exec('command -v age age-keygen 2>/dev/null')) === '') {
            $this->markTestSkipped('needs age and age-keygen on the PATH');
        }
        @mkdir($this->dir . '/origen', 0777, true);
        $privada = $this->dir . '/origen/clave.txt';
        shell_exec('age-keygen -o ' . escapeshellarg($privada) . ' 2>/dev/null');
        preg_match('/age1[a-z0-9]{58}/', (string)file_get_contents($privada), $m);
        $this->assertNotEmpty($m);

        return [$m[0], $privada];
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
