<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Nucleo\ManejadorDeErrores;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ManejadorDeErroresTest extends TestCase
{
    public function testFormatearIncluyeMensajeArchivoYLinea(): void
    {
        $e = new RuntimeException('detalle interno de prueba');
        $linea = __LINE__ - 1;

        $log = ManejadorDeErrores::formatear($e);

        self::assertStringContainsString('detalle interno de prueba', $log);
        self::assertStringContainsString(__FILE__, $log);
        self::assertStringContainsString((string) $linea, $log);
    }

    public function testManejarPone500YMuestraUnMensajeGenericoSinElDetalleInterno(): void
    {
        ob_start();
        ManejadorDeErrores::manejar(new RuntimeException('contraseña de la base: secreta123'));
        $salida = (string) ob_get_clean();

        self::assertSame(500, http_response_code());
        self::assertStringContainsString('Ocurrió un error', $salida);
        self::assertStringNotContainsString('secreta123', $salida, 'el detalle interno nunca debe llegar a la respuesta');
    }

    /** PostgreSQL pone la fila en las lineas de abajo, y la palabra cambia con el idioma del servidor. */
    public function testElLogNoLlevaLaFilaQueRechazoLaBase(): void
    {
        foreach (['DETAIL', 'DETALLE'] as $palabra) {
            $log = ManejadorDeErrores::formatear(new RuntimeException(
                "SQLSTATE[23505]: Unique violation: 7 ERROR:  llave duplicada\n{$palabra}:  Key (email)=(zoe@example.com) already exists."
            ));
            self::assertStringContainsString('llave duplicada', $log);
            self::assertStringNotContainsString('zoe@example.com', $log);
        }
    }
}
