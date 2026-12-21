<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use App\Support\Operacion\Copias;
use Tests\Support\PruebaDeCopias;

/**
 * Copias (bin/copias.php): the daily copy of a database, checked before it takes its name, and the rotation by the
 * date in the name. SQLite is tested for real; PostgreSQL with the real pg_dump when the tests are given a database
 * (TEST_PG_DSN, as the rest of the suite) and the tools are on the PATH.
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

    public function testRotatingDeletesOnlyTheOldCopiesOfThatSite(): void
    {
        $copias = new Copias($this->dir . '/copias', 30);
        mkdir($this->dir . '/copias');
        $dia = static fn(int $atras): string => date('Y-m-d', strtotime("-{$atras} days"));
        $archivos = [
            "genealogy-{$dia(31)}.dump" => true,   // one day too old: goes
            "genealogy-{$dia(400)}.sqlite" => true,
            "genealogy-{$dia(30)}.dump" => false,  // exactly the retention: stays
            'genealogy-' . date('Y-m-d') . '.dump' => false,
            "pos-{$dia(90)}.sqlite" => false,      // another site: not this call's business
            "genealogy-{$dia(90)}.txt" => false,   // not a copy
            "notas-{$dia(90)}" => false,
            'genealogy-ayer.dump' => false,
        ];
        foreach (array_keys($archivos) as $nombre) {
            file_put_contents($this->dir . '/copias/' . $nombre, 'x');
        }

        $borrados = $copias->rotar('genealogy');

        sort($borrados);
        $esperados = array_keys(array_filter($archivos));
        sort($esperados);
        $this->assertSame($esperados, $borrados);
        foreach ($archivos as $nombre => $seBorra) {
            $this->assertSame(!$seBorra, file_exists($this->dir . '/copias/' . $nombre), $nombre);
        }
        array_map('unlink', glob($this->dir . '/copias/*') ?: []);
    }

    public function testTheSendCommandGetsTheQuotedPath(): void
    {
        $copias = new Copias($this->dir . '/copias');
        mkdir($this->dir . '/copias');
        $origen = $this->dir . "/copias/con espacio y 'comilla'.sqlite";
        file_put_contents($origen, 'contenido');
        $destino = $this->dir . '/copias/enviado';

        $copias->enviar('cp {archivo} ' . escapeshellarg($destino), $origen);

        $this->assertSame('contenido', file_get_contents($destino));
        unlink($origen);
        unlink($destino);
    }

    public function testAFailingSendCommandIsAnErrorAndOneWithoutThePlaceholderIsRefused(): void
    {
        $copias = new Copias($this->dir . '/copias');

        try {
            $copias->enviar('sh -c "echo no hay red >&2; exit 3" {archivo}', $this->dir . '/x');
            $this->fail('the command failed');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('falló', $e->getMessage());
            $this->assertStringContainsString('no hay red', $e->getMessage());
        }
        $this->expectException(\InvalidArgumentException::class);
        $copias->enviar('true', $this->dir . '/x');
    }
}
