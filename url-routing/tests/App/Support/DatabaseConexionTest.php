<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeDatabase;
use Tests\Support\TestDatabases;

/** Database: el CRUD con identificadores simples, la conexión de PostgreSQL, las transacciones y la elección de la base de un sitio. */
final class DatabaseConexionTest extends PruebaDeDatabase
{

    #[DataProvider('drivers')]
    public function testCrudWithPlainIdentifiers(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'pos');

        $db->insert('usuarios', ['id' => 50, 'email' => 'x@example.com', 'nombre' => 'Equis']);
        $this->assertSame(1, $db->update('usuarios', ['nombre' => 'Ye'], ['id' => 50]));
        $this->assertSame('Ye', $db->fetchValue('SELECT nombre FROM usuarios WHERE id = ?', [50]));
        $this->assertSame(1, $db->delete('usuarios', ['id' => 50]));
        $this->assertNull($db->fetchOne('SELECT * FROM usuarios WHERE id = ?', [50]));
    }

    /**
     * PostgreSQL's JIT compiled the visitor's searches on every request (2.5 s of a 70 ms query with 20,000
     * personas), whatever the server's own setting says; the connection turns it off.
     */
    #[DataProvider('drivers')]
    public function testPostgresConnectionsHaveJitTurnedOff(string $driver): void
    {
        if ($driver !== 'pgsql') {
            $this->markTestSkipped('JIT is a PostgreSQL setting.');
        }
        $db = TestDatabases::fresh($driver, 'pos');

        $this->assertSame('off', $db->fetchValue('SHOW jit'));
    }

    #[DataProvider('drivers')]
    public function testTransactionRollsBackOnError(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'pos');

        try {
            $db->transaction(function (Database $tx): void {
                $tx->insert('usuarios', ['id' => 60, 'email' => 'a@example.com', 'nombre' => 'A']);
                $tx->insert('usuarios', ['id' => 61, 'email' => 'a@example.com', 'nombre' => 'B']); // duplicate email
            });
            $this->fail('Unique violation should propagate');
        } catch (\PDOException) {
        }

        $this->assertNull($db->fetchOne('SELECT id FROM usuarios WHERE id = ?', [60]));
    }

    #[DataProvider('drivers')]
    public function testQueryErrorsPropagateInsteadOfLookingLikeNoRows(string $driver): void
    {
        $this->expectException(\PDOException::class);

        TestDatabases::fresh($driver, 'pos')->fetchAll('SELECT * FROM no_such_table');
    }

    public function testSqliteEnforcesForeignKeys(): void
    {
        $db = TestDatabases::fresh('sqlite', 'pos');

        $this->expectException(\PDOException::class);
        $db->insert('deseos', ['usuario_id' => 999, 'producto_id' => 999]);
    }

    public function testForSiteFallsBackToALocalSqliteFile(): void
    {
        putenv('DB_DSN_TESTSITE');
        putenv('DB_DSN');

        $db = Database::forSite('testsite');
        $ref = new \ReflectionProperty(Database::class, 'dsn');

        $this->assertStringEndsWith('/var/testsite.sqlite', $ref->getValue($db));
    }

    public function testForSiteUsesOnlyTheSiteSpecificVariable(): void
    {
        putenv('DB_DSN=sqlite:/tmp/compartida.sqlite');
        putenv('DB_DSN_TESTSITE=sqlite:/tmp/especifica.sqlite');

        try {
            $ref = new \ReflectionProperty(Database::class, 'dsn');
            $this->assertSame('sqlite:/tmp/especifica.sqlite', $ref->getValue(Database::forSite('testsite')));
            // A shared DB_DSN is ignored: two sites in one database would mix
            // their same-named tables.
            $this->assertStringEndsWith('/var/otro.sqlite', $ref->getValue(Database::forSite('otro')));
        } finally {
            putenv('DB_DSN');
            putenv('DB_DSN_TESTSITE');
        }
    }
}
