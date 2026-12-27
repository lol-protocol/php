<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * PostgreSQL: whoever asks for the next number keeps the turn until the transaction ends, so two purchases or two
 * forms at the same moment do not read the same maximum. SQLite does it from BEGIN (DatabaseTurnoDeEscrituraTest).
 */
final class DatabaseTurnoDeNumeroTest extends TestCase
{
    public function testASecondOneWaitsForTheNumberUntilTheFirstOneCommits(): void
    {
        if (!getenv('TEST_PG_DSN')) {
            $this->markTestSkipped('Needs TEST_PG_DSN.');
        }
        $primera = TestDatabases::fresh('pgsql', 'pos');
        $segunda = new Database((string)getenv('TEST_PG_DSN'), (string)getenv('TEST_PG_USER'), (string)getenv('TEST_PG_PASSWORD'));
        $segunda->pdo()->exec('SET search_path TO ' . $primera->valor('SELECT current_schema()'));
        $segunda->pdo()->exec("SET lock_timeout = '100ms'");
        $pedir = static fn(Database $db): int => $db->transaccion(fn(Database $db): int => $db->siguienteNumero('ordenes', 'id'));

        $primera->transaccion(function (Database $db) use ($segunda, $pedir): void {
            $db->siguienteNumero('ordenes', 'id');
            try {
                $pedir($segunda);
                $this->fail('the second one should have waited');
            } catch (\PDOException $e) {
                $this->assertSame('55P03', $e->getCode(), $e->getMessage());
            }
        });

        $this->assertSame(1, $pedir($segunda), 'once the first one ends, the turn is free');
    }
}
