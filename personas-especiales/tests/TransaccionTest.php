<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Transaccion;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TransaccionTest extends TestCase
{
    use ConBaseLimpia;

    protected function setUp(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS prueba_transaccion');
        $this->pdo->exec('CREATE TABLE prueba_transaccion (n INTEGER)');
    }

    protected function tearDown(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS prueba_transaccion');
    }

    private function filas(): int
    {
        return (int) $this->pdo->query('SELECT count(*) FROM prueba_transaccion')?->fetchColumn();
    }

    public function testConfirmaYDevuelveLoQueDaLaAccion(): void
    {
        $resultado = Transaccion::en($this->pdo, function (): string {
            $this->pdo->exec('INSERT INTO prueba_transaccion VALUES (1)');

            return 'listo';
        });

        self::assertSame('listo', $resultado);
        self::assertSame(1, $this->filas());
        self::assertFalse($this->pdo->inTransaction());
    }

    public function testSiLaAccionFallaDeshaceTodoYDejaPasarElError(): void
    {
        try {
            Transaccion::en($this->pdo, function (): void {
                $this->pdo->exec('INSERT INTO prueba_transaccion VALUES (1)');
                throw new RuntimeException('falló');
            });
            self::fail('Debía propagar el error.');
        } catch (RuntimeException $e) {
            self::assertSame('falló', $e->getMessage());
        }

        self::assertSame(0, $this->filas());
        self::assertFalse($this->pdo->inTransaction());
    }

    public function testEnLaActualSeSumaALaTransaccionAbiertaSinCerrarla(): void
    {
        $this->pdo->beginTransaction();
        Transaccion::enLaActual($this->pdo, fn () => $this->pdo->exec('INSERT INTO prueba_transaccion VALUES (1)'));

        self::assertTrue($this->pdo->inTransaction(), 'No cierra la de quien llama.');
        $this->pdo->rollBack();
        self::assertSame(0, $this->filas(), 'Lo hecho dentro seguía siendo de la transacción de fuera.');
    }

    public function testEnLaActualSinTransaccionAbiertaAbreLaSuya(): void
    {
        Transaccion::enLaActual($this->pdo, fn () => $this->pdo->exec('INSERT INTO prueba_transaccion VALUES (1)'));

        self::assertSame(1, $this->filas());
        self::assertFalse($this->pdo->inTransaction());
    }
}
