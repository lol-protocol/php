<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Operacion\Copias;
use Tests\Support\PruebaDeCopias;

/**
 * Copias with the real pg_dump (and the restore of verificar), when the tests are given a PostgreSQL database; see CopiasTest.
 */
class CopiasPostgresTest extends PruebaDeCopias
{
    public function testACopyOfPostgresIsADumpThatPgRestoreCanRead(): void
    {
        [$dsn, $usuario, $clave] = $this->postgres();

        $archivo = (new Copias($this->dir . '/copias'))->respaldar('genealogy', $dsn, $usuario, $clave);

        $this->assertSame($this->dir . '/copias/genealogy-' . date('Y-m-d') . '.dump', $archivo);
        $this->assertGreaterThan(0, filesize($archivo));
        $this->assertSame('0600', substr(sprintf('%o', fileperms($archivo)), -4));
        $this->assertSame([], glob($this->dir . '/copias/*.parcial'));
        unlink($archivo);
    }

    public function testAFailingPgDumpLeavesNothingAndSaysWhy(): void
    {
        [$dsn, $usuario, $clave] = $this->postgres();
        $copias = new Copias($this->dir . '/copias');

        try {
            $copias->respaldar('genealogy', $dsn . ';dbname=no_existe_esta_base', $usuario, $clave);
            $this->fail('the database does not exist');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('pg_dump falló', $e->getMessage());
        }

        $this->assertSame([], glob($this->dir . '/copias/*'));
        $this->expectException(\RuntimeException::class);
        $copias->respaldar('genealogy', 'pgsql:host=127.0.0.1');
    }

    public function testVerificarRestoresAPostgresDumpIntoAScratchDatabaseAndDropsIt(): void
    {
        [$dsn, $usuario, $clave] = $this->postgres();
        if (trim((string)shell_exec('command -v createdb dropdb psql 2>/dev/null')) === '') {
            $this->markTestSkipped('needs createdb, dropdb and psql on the PATH');
        }
        $pg = [];
        foreach (explode(';', substr($dsn, strlen('pgsql:'))) as $par) {
            [$k, $v] = array_pad(explode('=', $par, 2), 2, '');
            $pg += match ($k) {
                'host' => ['PGHOST' => $v],
                'port' => ['PGPORT' => $v],
                default => [],
            };
        }
        $pg += ['PGUSER' => $usuario, 'PGPASSWORD' => $clave];
        // the test database may be empty: give the dump a table with two rows to find again
        $origen = new \PDO($dsn, $usuario, $clave, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $origen->exec('DROP TABLE IF EXISTS copias_verificar_prueba');
        $origen->exec('CREATE TABLE copias_verificar_prueba (id INTEGER PRIMARY KEY)');
        $origen->exec('INSERT INTO copias_verificar_prueba (id) VALUES (1), (2)');
        try {
            $archivo = (new Copias($this->dir . '/copias'))->respaldar('genealogy', $dsn, $usuario, $clave);
            $tablas = (new Copias(''))->verificar($archivo, null, $pg);
        } finally {
            $origen->exec('DROP TABLE IF EXISTS copias_verificar_prueba');
        }

        $this->assertSame(2, $tablas['copias_verificar_prueba'], 'the rows came back from the restored copy');
        $quedan = shell_exec('PGPASSWORD=' . escapeshellarg($clave) . ' psql -X -A -t -h ' . escapeshellarg($pg['PGHOST'] ?? 'localhost') . ' -p ' . escapeshellarg($pg['PGPORT'] ?? '5432') . ' -U ' . escapeshellarg($usuario) . " -d postgres -c \"SELECT count(*) FROM pg_database WHERE datname LIKE 'copias_verificar_%'\" 2>&1");
        $this->assertSame('0', trim((string)$quedan), 'the scratch database is gone');
        unlink($archivo);
    }
}
