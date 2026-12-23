<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Nucleo\Transaccion;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Transaccion::correr(): una transaccion, o un SAVEPOINT si ya hay una abierta. A proposito NO extiende
 * IntegracionTestCase: lo que se prueba es justamente quien abre y quien cierra la transaccion. Usa tablas temporales.
 */
final class TransaccionTest extends TestCase
{
    protected function setUp(): void
    {
        $db = Database::connection();
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $db->exec('DROP TABLE IF EXISTS pg_temp.tx_prueba');
        $db->exec('CREATE TEMP TABLE tx_prueba (n INT)');
    }

    protected function tearDown(): void
    {
        $db = Database::connection();
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $db->exec('DROP TABLE IF EXISTS pg_temp.tx_prueba');
    }

    private static function cuantos(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM pg_temp.tx_prueba')->fetchColumn();
    }

    private static function insertar(int $n): void
    {
        Database::connection()->exec("INSERT INTO pg_temp.tx_prueba VALUES ({$n})");
    }

    private static function existeElSavepoint(string $nombre): bool
    {
        try {
            Database::connection()->exec("ROLLBACK TO SAVEPOINT {$nombre}");

            return true;
        } catch (PDOException) {
            // Postgres aborta la transaccion si el savepoint no existe: el que llama la deshace y sigue.
            return false;
        }
    }

    public function testSinTransaccionAbiertaLaAbreDevuelveLoDeLaOperacionYGuarda(): void
    {
        $db = Database::connection();

        $devuelto = Transaccion::correr($db, function () use ($db): string {
            self::assertTrue($db->inTransaction());
            self::insertar(1);

            return 'listo';
        });

        self::assertSame('listo', $devuelto);
        self::assertFalse($db->inTransaction(), 'cierra la transaccion que abrio');
        self::assertSame(1, self::cuantos(), 'lo escrito queda guardado');
    }

    public function testSiLaOperacionFallaDeshaceTodoYRelanzaLaMismaExcepcion(): void
    {
        $db = Database::connection();
        $error = new RuntimeException('se rompio');

        $relanzada = null;
        try {
            Transaccion::correr($db, function () use ($error): void {
                self::insertar(1);
                throw $error;
            });
        } catch (RuntimeException $e) {
            $relanzada = $e;
        }
        self::assertSame($error, $relanzada, 'relanza la misma excepcion');

        self::assertFalse($db->inTransaction());
        self::assertSame(0, self::cuantos(), 'nada de lo escrito queda');
    }

    public function testDentroDeUnaTransaccionDeAfueraSeAnidaYNoLaCierra(): void
    {
        $db = Database::connection();
        $db->beginTransaction();
        self::insertar(1);

        $devuelto = Transaccion::correr($db, static function (): int {
            self::insertar(2);

            return 42;
        });

        self::assertSame(42, $devuelto);
        self::assertTrue($db->inTransaction(), 'la transaccion de afuera sigue abierta');
        self::assertSame(2, self::cuantos());
        $db->rollBack();
        self::assertSame(0, self::cuantos(), 'lo anidado depende de que la de afuera termine bien');
    }

    public function testSiFallaLaAnidadaSeDeshaceSoloLoSuyoYLaDeAfueraSigue(): void
    {
        $db = Database::connection();
        $db->beginTransaction();
        self::insertar(1);

        $relanzada = false;
        try {
            Transaccion::correr($db, function (): void {
                self::insertar(2);
                throw new RuntimeException('falla la anidada');
            });
        } catch (RuntimeException) {
            $relanzada = true;
        }
        self::assertTrue($relanzada, 'la anidada tambien relanza');

        self::assertTrue($db->inTransaction());
        self::assertSame(1, self::cuantos(), 'queda lo de afuera y no lo de la anidada');
        $db->commit();
        self::assertSame(1, self::cuantos());
    }

    public function testElSavepointSeLiberaAlTerminarBien(): void
    {
        $db = Database::connection();
        $db->beginTransaction();

        Transaccion::correr($db, static fn (): null => null);

        self::assertFalse(self::existeElSavepoint('anidada_1'), 'un savepoint liberado ya no existe');
        $db->rollBack();
    }

    public function testElSavepointSeLiberaTambienAlFallar(): void
    {
        $db = Database::connection();
        $db->beginTransaction();

        try {
            Transaccion::correr($db, static function (): void {
                throw new RuntimeException('falla');
            });
        } catch (RuntimeException) {
        }

        self::assertFalse(self::existeElSavepoint('anidada_1'));
        $db->rollBack();
    }

    public function testCadaAnidadaDeAlturaDistintaTieneSuNombreYLaSiguienteReusaElPrimero(): void
    {
        $db = Database::connection();
        $db->beginTransaction();

        // Dos anidadas una dentro de otra: la de adentro es la 2.
        Transaccion::correr($db, function () use ($db): void {
            self::assertTrue(self::existeElSavepoint('anidada_1'), 'la de afuera es la 1');
            Transaccion::correr($db, function (): void {
                self::assertTrue(self::existeElSavepoint('anidada_2'), 'la de adentro es la 2');
            });
        });

        // Una anidada que viene despues, ya sin ninguna abierta, vuelve a ser la 1: el contador baja al terminar.
        $vista = null;
        Transaccion::correr($db, function () use (&$vista): void {
            $vista = self::existeElSavepoint('anidada_1');
        });

        self::assertTrue($vista, 'despues de terminar las anteriores, la siguiente vuelve a llamarse anidada_1');
        $db->rollBack();
    }
}
