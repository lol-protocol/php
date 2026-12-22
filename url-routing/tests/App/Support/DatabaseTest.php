<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeDatabase;
use Tests\Support\TestDatabases;

/**
 * Database: the next number of a group, the retry on a unique-key clash, the refusal of injected names and plain CRUD.
 */
class DatabaseTest extends PruebaDeDatabase
{
    public function testSiguienteNumeroEmpiezaEnUnoYSigueAlMayorDeSuGrupo(): void
    {
        $db = $this->db();
        $db->execute('CREATE TABLE t (grupo INTEGER NOT NULL, n INTEGER NOT NULL)');

        $this->assertSame(1, $db->siguienteNumero('t', 'n'));
        $db->execute('INSERT INTO t (grupo, n) VALUES (1, 1), (1, 2), (2, 7)');
        $this->assertSame(8, $db->siguienteNumero('t', 'n'));
        $this->assertSame(3, $db->siguienteNumero('t', 'n', ['grupo' => 1]));
        $this->assertSame(1, $db->siguienteNumero('t', 'n', ['grupo' => 9]));
    }

    public function testSiguienteNumeroRechazaUnNombreInyectado(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->siguienteNumero('t; DROP TABLE t', 'n');
    }

    public function testSoloUnChoqueDeUnicidadSeReintenta(): void
    {
        $db = $this->db();
        $db->execute('CREATE TABLE u (id INTEGER PRIMARY KEY, n INTEGER NOT NULL CHECK (n > 0))');
        $db->execute('INSERT INTO u (id, n) VALUES (1, 1)');

        // Pierde la carrera por el 1 la primera vez; la segunda lee el máximo que dejó el ganador.
        $intentos = 0;
        $id = $db->transaccionConReintento(function (Database $db) use (&$intentos): int {
            $intentos++;
            $id = $intentos === 1 ? 1 : $db->siguienteNumero('u', 'id');
            $db->execute('INSERT INTO u (id, n) VALUES (?, 1)', [$id]);

            return $id;
        });
        $this->assertSame([2, 2], [$id, $intentos]);

        // Un CHECK que rechaza el dato falla igual cada vez: se lanza al primer intento.
        $intentos = 0;
        try {
            $db->transaccionConReintento(function (Database $db) use (&$intentos): void {
                $intentos++;
                $db->execute('INSERT INTO u (id, n) VALUES (9, 0)');
            });
            $this->fail('El CHECK debió fallar');
        } catch (\PDOException $e) {
            $this->assertSame(1, $intentos);
            $this->assertFalse(Database::esChoqueDeUnicidad($e));
        }

        // Y si el choque no se va, tras los intentos se lanza.
        $intentos = 0;
        try {
            $db->transaccionConReintento(function (Database $db) use (&$intentos): void {
                $intentos++;
                $db->execute('INSERT INTO u (id, n) VALUES (1, 1)');
            }, 2);
            $this->fail('El choque debió lanzarse');
        } catch (\PDOException $e) {
            $this->assertSame(2, $intentos);
            $this->assertTrue(Database::esChoqueDeUnicidad($e));
        }
    }

    public function testInsertRejectsInjectedColumnName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->insert('personas', ['nombre) VALUES (1); DROP TABLE personas; --' => 'x']);
    }

    public function testInsertRejectsInjectedTableName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->insert('personas; DROP TABLE personas', ['nombre' => 'x']);
    }

    public function testUpdateRejectsInjectedWhereColumn(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->update('personas', ['nombre' => 'x'], ['1=1 OR id' => 1]);
    }

    public function testDeleteRejectsInjectedWhereColumn(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->delete('personas', ['id = id OR 1' => 1]);
    }

    public function testListArrayKeysAreNotValidColumns(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->insert('personas', ['x', 'y']);
    }

    public function testDeleteWithoutWhereIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->delete('personas', []);
    }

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
}
