<?php

declare(strict_types=1);

namespace Tests;

use RuntimeException;
use PHPUnit\Framework\TestCase;

/** Una migración ya aplicada que cambia: la suma de control detiene la corrida. */
final class MigradorCambiosTest extends TestCase
{
    use ConMigracionesDePrueba;

    public function testUnaMigracionAplicadaQueCambiaDetieneLaSiguienteCorridaSinAplicarNada(): void
    {
        $this->migracion('001_a.sql', 'CREATE TABLE pe_prueba_a (x INT)');
        $migrador = $this->migrador();
        $migrador->aplicar();

        // Alguien edita la 001 ya aplicada y, de paso, agrega una nueva.
        $this->migracion('001_a.sql', 'CREATE TABLE pe_prueba_a (x INT, y INT)');
        $this->migracion('002_b.sql', 'CREATE TABLE pe_prueba_b (z INT)');

        try {
            $migrador->aplicar();
            self::fail('Debía detenerse.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('001_a.sql', $e->getMessage());
            self::assertStringNotContainsString('002_b.sql', $e->getMessage());
        }

        $tabla = $this->pdo->query("SELECT to_regclass('pe_prueba_b')")?->fetchColumn();
        self::assertNull($tabla, 'No debe aplicar la nueva si una aplicada cambió.');
        self::assertTrue($this->candadoLibre());
    }

    public function testCambiarLosFinesDeLineaNoCuentaComoCambio(): void
    {
        $this->migracion('001_a.sql', "CREATE TABLE pe_prueba_a (\n    x INT\n)");
        $migrador = $this->migrador();
        $migrador->aplicar();

        // El mismo archivo guardado desde un sistema con fines de línea de Windows.
        $this->migracion('001_a.sql', "CREATE TABLE pe_prueba_a (\r\n    x INT\r\n)");

        self::assertSame([], $migrador->aplicar());
    }

    public function testUnaBaseAnteriorALaSumaAdoptaLaDeLosArchivosUnaVez(): void
    {
        $this->migracion('001_a.sql', 'CREATE TABLE pe_prueba_a (x INT)');
        $migrador = $this->migrador();
        $migrador->aplicar();
        // Como una base creada antes de que existiera la suma: sin la columna.
        $this->pdo->exec('ALTER TABLE schema_migraciones DROP COLUMN suma');

        self::assertSame([], $migrador->aplicar(), 'No debe fallar ni reaplicar.');
        $suma = $this->pdo->query("SELECT suma FROM schema_migraciones WHERE nombre = '001_a.sql'")?->fetchColumn();
        self::assertSame(64, strlen((string) $suma), 'Adopta la suma del archivo actual (SHA-256 en hexadecimal).');

        // Y a partir de ahí ya vigila: un cambio posterior se detecta.
        $this->migracion('001_a.sql', 'CREATE TABLE pe_prueba_a (x INT, y INT)');
        $this->expectException(RuntimeException::class);
        $migrador->aplicar();
    }

    public function testUnaMigracionArchivadaNoEsUnCambio(): void
    {
        $this->migracion('001_a.sql', 'CREATE TABLE pe_prueba_a (x INT)');
        $this->migrador()->aplicar();

        // Se archiva el archivo (ya no está en la carpeta): la base conserva su anotación y no pasa nada.
        unlink($this->carpeta . '/001_a.sql');

        self::assertSame([], $this->migrador()->aplicar());
    }
}
