<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use App\Support\Operacion\Copias;
use Tests\Support\PruebaDeCopias;

/**
 * bin/copias.php: a copy of a SQLite database, its permissions, replacing today's copy and what fails.
 */
class CopiasTest extends PruebaDeCopias
{
    public function testACopyOfSqliteHoldsWhatIsInTheWalAndIsNamedAfterToday(): void
    {
        [$db, $ruta] = $this->baseSqlite();
        $copias = new Copias($this->dir . '/copias');

        $archivo = $copias->respaldar('genealogy', 'sqlite:' . $ruta);

        $this->assertSame($this->dir . '/copias/genealogy-' . date('Y-m-d') . '.sqlite', $archivo);
        $copia = new Database('sqlite:' . $archivo);
        $this->assertSame('Rosa Elena', $copia->fetchValue('SELECT nombres FROM personas WHERE id = 1'), 'the row was still in the WAL of the source');
        $this->assertSame([], glob($this->dir . '/copias/*.parcial'), 'no half-written file is left');
        unset($db);
    }

    public function testACopyIsReadableByItsOwnerOnly(): void
    {
        [$db, $ruta] = $this->baseSqlite();

        $archivo = (new Copias($this->dir . '/copias'))->respaldar('genealogy', 'sqlite:' . $ruta);

        $this->assertSame('0600', substr(sprintf('%o', fileperms($archivo)), -4));
        $this->assertSame('0700', substr(sprintf('%o', fileperms($this->dir . '/copias')), -4), 'and the folder it created too');
        unset($db);
    }

    public function testTodaysCopyIsReplacedWhenTheJobRunsTwice(): void
    {
        [$db, $ruta] = $this->baseSqlite();
        $copias = new Copias($this->dir . '/copias');
        $copias->respaldar('genealogy', 'sqlite:' . $ruta);
        $db->execute("INSERT INTO personas (id, nombres) VALUES (2, 'Otra')");

        $archivo = $copias->respaldar('genealogy', 'sqlite:' . $ruta);

        $this->assertSame(2, (int)(new Database('sqlite:' . $archivo))->fetchValue('SELECT COUNT(*) FROM personas'));
        unset($db);
    }

    public function testAMissingDatabaseFailsAndLeavesNothing(): void
    {
        $copias = new Copias($this->dir . '/copias');

        try {
            $copias->respaldar('genealogy', 'sqlite:' . $this->dir . '/origen/no-existe.sqlite');
            $this->fail('there is nothing to copy');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('No existe la base SQLite', $e->getMessage());
        }

        $this->assertSame([], glob($this->dir . '/copias/*'));
    }

    public function testADatabaseWithoutTablesDoesNotPassTheCheck(): void
    {
        $vacia = $this->dir . '/origen/vacia.sqlite';
        (new \PDO('sqlite:' . $vacia))->exec('PRAGMA user_version = 1');
        $copias = new Copias($this->dir . '/copias');

        try {
            $copias->respaldar('pos', 'sqlite:' . $vacia);
            $this->fail('an empty copy is not a copy');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('no pasó la comprobación', $e->getMessage());
        }

        $this->assertSame([], glob($this->dir . '/copias/*'), 'neither the copy nor its partial file stays');
    }

    public function testAnUnknownEngineAndABadSiteNameAreRefused(): void
    {
        $copias = new Copias($this->dir . '/copias');

        try {
            $copias->respaldar('genealogy', 'mysql:host=x;dbname=y');
            $this->fail('only sqlite and pgsql');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('solo sqlite: y pgsql:', $e->getMessage());
        }
        $this->expectException(\InvalidArgumentException::class);
        $copias->respaldar('../fuera', 'sqlite::memory:');
    }

    public function testTheRetentionMustBeBetweenOneDayAndTenYears(): void
    {
        foreach ([0, -1, 3651] as $dias) {
            try {
                new Copias($this->dir, $dias);
                $this->fail("{$dias} days");
            } catch (\InvalidArgumentException) {
            }
        }
        $this->assertInstanceOf(Copias::class, new Copias($this->dir, 3650));
    }
}
