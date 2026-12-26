<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use Tests\Support\PruebaDeDatabase;

/** Database: el siguiente número de un grupo y los reintentos solo ante un choque de unicidad. */
final class DatabaseTest extends PruebaDeDatabase
{

    public function testSiguienteNumeroEmpiezaEnUnoYSigueAlMayorDeSuGrupo(): void
    {
        $db = $this->db();
        $db->ejecutar('CREATE TABLE t (grupo INTEGER NOT NULL, n INTEGER NOT NULL)');

        $this->assertSame(1, $db->siguienteNumero('t', 'n'));
        $db->ejecutar('INSERT INTO t (grupo, n) VALUES (1, 1), (1, 2), (2, 7)');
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
        $db->ejecutar('CREATE TABLE u (id INTEGER PRIMARY KEY, n INTEGER NOT NULL CHECK (n > 0))');
        $db->ejecutar('INSERT INTO u (id, n) VALUES (1, 1)');

        // Pierde la carrera por el 1 la primera vez; la segunda lee el máximo que dejó el ganador.
        $intentos = 0;
        $id = $db->transaccionConReintento(function (Database $db) use (&$intentos): int {
            $intentos++;
            $id = $intentos === 1 ? 1 : $db->siguienteNumero('u', 'id');
            $db->ejecutar('INSERT INTO u (id, n) VALUES (?, 1)', [$id]);

            return $id;
        });
        $this->assertSame([2, 2], [$id, $intentos]);

        // Un CHECK que rechaza el dato falla igual cada vez: se lanza al primer intento.
        $intentos = 0;
        try {
            $db->transaccionConReintento(function (Database $db) use (&$intentos): void {
                $intentos++;
                $db->ejecutar('INSERT INTO u (id, n) VALUES (9, 0)');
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
                $db->ejecutar('INSERT INTO u (id, n) VALUES (1, 1)');
            }, 2);
            $this->fail('El choque debió lanzarse');
        } catch (\PDOException $e) {
            $this->assertSame(2, $intentos);
            $this->assertTrue(Database::esChoqueDeUnicidad($e));
        }
    }
}
