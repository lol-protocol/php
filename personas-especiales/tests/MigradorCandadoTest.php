<?php

declare(strict_types=1);

namespace Tests;

use PDOException;
use PersonasEspeciales\Migrador;
use PHPUnit\Framework\TestCase;

/** El candado del migrador: una sola corrida a la vez, y se libera siempre. */
final class MigradorCandadoTest extends TestCase
{
    use ConMigracionesDePrueba;

    public function testElCandadoSeLiberaAlTerminar(): void
    {
        $this->migracion('001_a.sql', 'CREATE TABLE pe_prueba_a (x INT)');
        $this->migrador()->aplicar();

        self::assertTrue($this->candadoLibre());
    }

    public function testElCandadoSeLiberaSiUnaMigracionFalla(): void
    {
        $this->migracion('001_a.sql', 'SELECT * FROM no_existe');

        try {
            $this->migrador()->aplicar();
            self::fail('Debía fallar.');
        } catch (PDOException) {
            // esperado
        }

        self::assertTrue($this->candadoLibre());
    }

    public function testUnaSegundaInstanciaEsperaMientrasOtraTieneElCandado(): void
    {
        $dsn = (string) getenv('TEST_PG_DSN');
        // Esta conexión simula a la instancia que está migrando: tiene el candado.
        $this->pdo->query('SELECT pg_advisory_lock(' . Migrador::CLAVE_CANDADO . ')');

        $proceso = proc_open(
            [PHP_BINARY, __DIR__ . '/../bin/migrar.php'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $tuberias,
            null,
            [
                'PE_DSN' => $dsn,
                'PE_USER' => (string) getenv('TEST_PG_USER'),
                'PE_PASSWORD' => (string) getenv('TEST_PG_PASSWORD'),
                'PATH' => (string) getenv('PATH'),
            ],
        );
        self::assertIsResource($proceso);

        try {
            // Mientras la otra instancia tiene el candado, esta no avanza. Sin candado terminaría de inmediato.
            usleep(1_500_000);
            self::assertTrue(proc_get_status($proceso)['running'], 'La segunda instancia no esperó el candado.');

            $this->pdo->query('SELECT pg_advisory_unlock(' . Migrador::CLAVE_CANDADO . ')');

            $limite = microtime(true) + 15;
            while (proc_get_status($proceso)['running'] && microtime(true) < $limite) {
                usleep(100_000);
            }
            self::assertFalse(proc_get_status($proceso)['running'], 'No terminó al liberarse el candado.');
            $salida = (string) stream_get_contents($tuberias[1]);
            self::assertStringContainsString('sin migraciones pendientes', $salida);
        } finally {
            if (proc_get_status($proceso)['running']) {
                proc_terminate($proceso);
            }
            fclose($tuberias[1]);
            fclose($tuberias[2]);
            proc_close($proceso);
        }
    }
}
