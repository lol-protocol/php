<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Respaldo\RespaldoFallido;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * El respaldo con pg_dump de verdad, contra la base de los tests (variables DB_*), y el comando
 * bin/respaldar.php corrido en otro proceso. Cada test trabaja en su propia carpeta temporal.
 * No necesita datos de ejemplo mas alla de que la base tenga las tablas.
 */
final class RespaldoDeLaBaseTest extends RespaldoTestCase
{
    public function testHaceUnRespaldoQuePgRestorePuedeLeerConLosDatos(): void
    {
        $ahora = new DateTimeImmutable('2026-10-14 03:15:00', new DateTimeZone('UTC'));

        $resultado = $this->respaldo()->respaldar($ahora);

        self::assertSame($this->carpeta . '/' . self::conexion()['nombre'] . '-20261014-031500.dump', $resultado['archivo']);
        self::assertFileExists($resultado['archivo']);
        self::assertGreaterThan(1000, $resultado['bytes']);
        self::assertSame($resultado['bytes'], filesize($resultado['archivo']));
        self::assertSame([], $resultado['eliminados']);
        self::assertSame([], $resultado['advertencias']);
        self::assertSame([basename($resultado['archivo'])], $this->archivos(), 'nada mas que el respaldo: ni un .parcial');

        $listado = (string) shell_exec('pg_restore --list ' . escapeshellarg($resultado['archivo']) . ' 2>&1');
        self::assertStringContainsString(' TABLE DATA public boletas ', $listado);
        self::assertStringContainsString(' TABLE DATA public clientes ', $listado);
    }

    public function testLaCarpetaYElArchivoSonSoloDelDuenio(): void
    {
        $resultado = $this->respaldo()->respaldar();

        self::assertSame('0700', substr(sprintf('%o', fileperms($this->carpeta)), -4));
        self::assertSame('0600', substr(sprintf('%o', fileperms($resultado['archivo'])), -4));
    }

    public function testSiFallaNoDejaUnArchivoNiBorraLosRespaldosAnteriores(): void
    {
        $base = self::conexion()['nombre'];
        $viejo = $this->dejar($this->nombre($base, '2020-01-01 00:00:00'));
        $conexionMala = ['clave' => 'clave-que-no-es-la-de-la-base-12345'] + self::conexion();

        try {
            $this->respaldo(14, 'pg_dump', $conexionMala)->respaldar();
            self::fail('con la clave equivocada el respaldo tenia que fallar');
        } catch (RespaldoFallido $e) {
            self::assertStringContainsString('pg_dump terminó con el código', $e->getMessage());
            self::assertStringNotContainsString('clave-que-no-es-la-de-la-base-12345', $e->getMessage(), 'la clave no sale en los mensajes');
        }

        self::assertSame([basename($viejo)], $this->archivos(), 'ni un .parcial, y el respaldo viejo sigue ahi aunque sea de 2020');
    }

    public function testSiNoEstaPgDumpLoDiceClaro(): void
    {
        try {
            $this->respaldo(14, '/no/existe/pg_dump')->respaldar();
            self::fail('sin pg_dump no hay respaldo');
        } catch (RespaldoFallido $e) {
            self::assertStringContainsString('No se pudo ejecutar /no/existe/pg_dump', $e->getMessage());
        }
        self::assertSame([], $this->archivos());
    }

    public function testNoPisaUnRespaldoDelMismoSegundo(): void
    {
        $ahora = new DateTimeImmutable('2026-10-14 03:15:00', new DateTimeZone('UTC'));
        $existente = $this->dejar($this->nombre(self::conexion()['nombre'], '2026-10-14 03:15:00'), 'original');

        try {
            $this->respaldo()->respaldar($ahora);
            self::fail('no tenia que pisar el respaldo existente');
        } catch (RespaldoFallido $e) {
            self::assertStringContainsString('no se pisa', $e->getMessage());
        }
        self::assertSame('original', file_get_contents($existente));
    }

    public function testNoAceptaConservarMenosDeUnDiaNiUnNombreDeBaseRaro(): void
    {
        foreach ([0, -3] as $dias) {
            try {
                $this->respaldo($dias);
                self::fail("{$dias} dias no tenia que aceptarse");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(InvalidArgumentException::class);
        $this->respaldo(14, 'pg_dump', ['nombre' => '../../etc/pasaporte'] + self::conexion());
    }

    public function testUnaCarpetaQueEsUnArchivoOUnEnlaceSeRechaza(): void
    {
        file_put_contents($this->carpeta, 'soy un archivo');
        try {
            $this->respaldo()->respaldar();
            self::fail('una carpeta que es un archivo no sirve');
        } catch (RespaldoFallido $e) {
            self::assertStringContainsString('no es una carpeta', $e->getMessage());
        } finally {
            unlink($this->carpeta);
        }
    }
}
