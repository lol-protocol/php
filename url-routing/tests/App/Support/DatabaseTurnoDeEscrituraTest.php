<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;

/**
 * Two processes on the same SQLite file: a transaction that reads and then writes keeps its turn, and whoever comes
 * meanwhile waits for it instead of making it fail.
 */
final class DatabaseTurnoDeEscrituraTest extends TestCase
{
    private string $archivo;

    protected function setUp(): void
    {
        $this->archivo = (string)tempnam(sys_get_temp_dir(), 'turno');
        $this->conexion()->ejecutar('CREATE TABLE cuenta (n INTEGER)');
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->archivo . '*') ?: []);
    }

    /** A connection of its own, that gives up almost at once when it has to wait. */
    private function conexion(): Database
    {
        $db = new Database('sqlite:' . $this->archivo);
        $db->pdo()->exec('PRAGMA busy_timeout = 50');

        return $db;
    }

    public function testATransactionThatReadsAndThenWritesIsNotBrokenByAnotherWriter(): void
    {
        [$primera, $segunda] = [$this->conexion(), $this->conexion()];
        $espero = false;

        $primera->transaccion(function (Database $db) use ($segunda, &$espero): void {
            $db->valor('SELECT COUNT(*) FROM cuenta');
            try {
                $segunda->ejecutar('INSERT INTO cuenta (n) VALUES (2)');
            } catch (\PDOException) {
                $espero = true;   // with the real busy_timeout it would wait until the first one commits
            }
            $db->ejecutar('INSERT INTO cuenta (n) VALUES (1)');
        });

        $this->assertTrue($espero, 'the second writer had to wait');
        $this->assertSame(1, (int)$primera->valor('SELECT COUNT(*) FROM cuenta'));
    }

    public function testATransactionThatCannotGetItsTurnFailsAndTheNextOneWorks(): void
    {
        [$primera, $segunda] = [$this->conexion(), $this->conexion()];

        $primera->transaccion(function () use ($segunda): void {
            try {
                $segunda->transaccion(fn() => $this->fail('it should not have started'));
            } catch (\PDOException $e) {
                $this->assertStringContainsString('locked', $e->getMessage());
            }
        });

        $this->assertFalse($segunda->pdo()->inTransaction());
        $segunda->transaccion(fn(Database $db) => $db->ejecutar('INSERT INTO cuenta (n) VALUES (1)'));
        $this->assertSame(1, (int)$segunda->valor('SELECT COUNT(*) FROM cuenta'));
    }
}
