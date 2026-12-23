<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Nucleo\Database;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Texto que no es UTF-8 e ids que no caben en la base no llegan a las consultas: daban 500 (PostgreSQL los rechaza).
 * Ninguna de estas peticiones guarda nada, y la prueba de los formularios lo comprueba.
 */
final class EntradasHostilesTest extends HttpTestCase
{
    /** @return iterable<string, array{string, int}> */
    public static function consultas(): iterable
    {
        yield 'clientes' => ['page=clientes&q=%ff', 200];
        yield 'cobros' => ['page=cobros&cliente=%ff%fe', 200];
        yield 'pagos' => ['page=pagos&cliente=%c3%28', 200];
        yield 'csv' => ['page=cobros-csv&cliente=%ff', 200];
        yield 'ficha de un id enorme' => ['page=cliente&id=99999999999999999999', 404];
        yield 'edicion de un id enorme' => ['page=boleta-editar&id=2147483648', 404];
        yield 'alta de pago de un cliente enorme' => ['page=pago-nuevo&cliente_id=99999999999', 200];
        yield 'tablero de todos los siglos' => ['page=dashboard&desde=1000-01-01&hasta=9999-12-31', 200];
        yield 'tablero del primer anio' => ['page=dashboard&desde=0001-01-01&hasta=0001-12-31', 200];
    }

    #[DataProvider('consultas')]
    public function testUnaDireccionArmadaAManoNoEsUnError500(string $consulta, int $esperado): void
    {
        $this->assertStatus($esperado, $this->get($consulta), $consulta);
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function formularios(): iterable
    {
        $boleta = ['cliente_id' => '1', 'concepto' => 'x', 'monto' => '10', 'fecha_emision' => '2026-01-01', 'fecha_vencimiento' => 'no es una fecha'];
        yield 'boleta de un cliente enorme' => ['page=boleta-nueva', ['cliente_id' => '99999999999'] + $boleta];
        yield 'pago de una boleta enorme' => ['page=pago-nuevo&cliente_id=1', ['cliente_id' => '1', 'boleta_id' => '99999999999', 'monto' => '10', 'fecha_pago' => '2026-01-01', 'metodo' => 'transferencia']];
        yield 'cliente con pais que no es UTF-8' => ['page=cliente-nuevo', ['nombre' => 'N', 'email' => 'sin-arroba', 'pais_codigo' => "\xff"]];
    }

    /** @param array<string, string> $datos */
    #[DataProvider('formularios')]
    public function testUnFormularioArmadoAManoNoEsUnError500(string $consulta, array $datos): void
    {
        $antes = self::filasGuardadas();
        $formulario = $this->get($consulta)['cuerpo'];
        $datos += ['csrf_token' => self::campoOculto($formulario, 'csrf_token'), 'envio_token' => self::campoOculto($formulario, 'envio_token')];

        $this->assertStatus(200, $this->post($consulta, $datos), $consulta);
        self::assertSame($antes, self::filasGuardadas(), 'un envio roto no guarda nada');
    }

    private static function filasGuardadas(): int
    {
        return (int) Database::connection()->query('SELECT (SELECT COUNT(*) FROM boletas) + (SELECT COUNT(*) FROM pagos) + (SELECT COUNT(*) FROM clientes)')->fetchColumn();
    }
}
