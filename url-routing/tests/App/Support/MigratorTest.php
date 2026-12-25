<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeMigrator;
use Tests\Support\TestDatabases;

/**
 * Migrator: splitting statements, running the migrations once and what a failing one leaves.
 */
class MigratorTest extends PruebaDeMigrator
{
    public function testStatementsSplitOnLineEndingSemicolonsAndDropComments(): void
    {
        $sql = "-- a comment; with a semicolon\nCREATE TABLE a (x TEXT);\n\nINSERT INTO a VALUES ('uno; dos');\nSELECT 1;";

        $this->assertSame(
            ['CREATE TABLE a (x TEXT)', "INSERT INTO a VALUES ('uno; dos')", 'SELECT 1'],
            Migrator::statements($sql)
        );
    }

    #[DataProvider('drivers')]
    public function testMigrateIsIdempotent(string $driver): void
    {
        foreach (['genealogy', 'pos'] as $site) {
            $db = TestDatabases::fresh($driver, $site);
            $migrator = Migrator::forSite($db, $site);

            $this->assertSame([], $migrator->migrate(), "{$site}: nothing pending after the first run");
            $esperadas = $site === 'genealogy'
                ? ['genealogy/001_esquema_inicial', 'genealogy/002_personas_viva', 'genealogy/003_persona_alias', 'genealogy/004_indices_de_listados', 'genealogy/005_pedidos_retiro', 'genealogy/006_pedidos_retiro_marcas', 'genealogy/007_pedidos_retiro_depurados', 'genealogy/008_supresiones_persona', 'genealogy/009_grupo_alias', 'genealogy/010_actualizado_en', 'genealogy/011_rectificaciones_persona', 'genealogy/012_pedidos_retiro_avisados', 'genealogy/013_solicitudes_persona', 'genealogy/014_entregas_persona', 'genealogy/015_solicitudes_avisadas', 'genealogy/016_exclusion', 'genealogy/017_exclusion_evento', 'genealogy/018_exclusion_una_abierta', 'genealogy/019_exclusion_contacto', 'genealogy/020_exclusion_bloqueo', 'genealogy/021_exclusion_avisada', 'genealogy/022_textos_revisados', 'genealogy/023_colecciones_privadas']
                : ['pos/001_esquema_inicial', 'pos/002_ordenes_codigo', 'pos/003_orden_eventos_orden'];
            $this->assertSame($esperadas, array_column($db->fetchAll('SELECT version FROM schema_migrations ORDER BY version'), 'version'));
        }
    }

    #[DataProvider('drivers')]
    public function testFailingMigrationLeavesNothingBehind(string $driver): void
    {
        $dir = sys_get_temp_dir() . '/migrator-' . getmypid() . '-' . $driver;
        @mkdir("{$dir}/migrations", 0777, true);
        file_put_contents("{$dir}/migrations/001_ok.sql", "CREATE TABLE ok_uno (id INTEGER PRIMARY KEY);\n");
        file_put_contents("{$dir}/migrations/002_rota.sql", "CREATE TABLE ok_dos (id INTEGER PRIMARY KEY);\nNOT VALID SQL;\n");

        $db = $driver === 'sqlite' ? new Database('sqlite::memory:') : TestDatabases::fresh($driver, 'pos');
        $migrator = new Migrator($db, $dir, 'prueba');

        try {
            $migrator->migrate();
            $this->fail('The broken migration should throw');
        } catch (\PDOException) {
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }

        $versiones = array_column($db->fetchAll('SELECT version FROM schema_migrations'), 'version');
        $this->assertContains('prueba/001_ok', $versiones);
        $this->assertNotContains('prueba/002_rota', $versiones);

        // Transactional DDL: the table created before the error was rolled back too.
        $this->expectException(\PDOException::class);
        $db->fetchAll('SELECT * FROM ok_dos');
    }

    #[DataProvider('drivers')]
    public function testSchemaEnforcesDigitWidthOfIds(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');

        $this->expectException(\PDOException::class);
        // 9 digits: would produce a URL that routes to "suceso", not "persona".
        $db->insert('personas', ['id' => 612847310, 'nombres' => 'X', 'apellidos' => 'Y']);
    }

    #[DataProvider('drivers')]
    public function testTwoSitesInOneDatabaseFailLoudly(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');

        // Both schemas define usuarios/grupos/colecciones: the POS migration
        // must not be skipped as "already applied" — it has to fail.
        $this->expectException(\PDOException::class);
        Migrator::forSite($db, 'pos')->migrate();
    }
}
