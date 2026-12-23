<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Notas\NotaCreditoRepository;
use App\Repositories\Pagos\PagoRepository;
use PDOException;

/**
 * Cada boleta, pago y nota de credito guarda la tasa de cambio de su dia (migracion
 * 011): cambiar monedas.tasa_a_usd despues no mueve los ingresos ni los cobros ya
 * cargados. Solo la cartera pendiente se valua a la tasa de hoy.
 *
 * Los tests usan una moneda sin ningun movimiento en la base y fechas de 2090 en
 * adelante, asi cada total es exactamente lo que el test cargo, sin depender del seed.
 * Todo se deshace con la transaccion del test, tasas incluidas.
 */
final class TasaDelDiaTest extends TasaDelDiaTestCase
{
    public function testCadaFilaNuevaGrabaLaTasaDeSuMonedaDeEseMomento(): void
    {
        $this->fijarTasa('1.25000000');
        $boleta = $this->boleta();
        $pago = $this->pago($boleta, '400.00');
        $nota = (new NotaCreditoRepository())->crear([
            'boleta_id' => $boleta, 'cliente_id' => $this->clienteId, 'monto' => '10.00',
            'moneda_codigo' => $this->moneda, 'fecha' => '2090-03-25', 'motivo' => 'Prueba',
        ]);

        self::assertSame('1.250000000000', $this->tasaGrabada('boletas', $boleta));
        self::assertSame('1.250000000000', $this->tasaGrabada('pagos', $pago));
        self::assertSame('1.250000000000', $this->tasaGrabada('notas_credito', $nota), 'con el pago a 1.25, la nota tambien');
    }

    public function testCambiarLaTasaDeLaMonedaNoTocaLasFilasYaCargadas(): void
    {
        $this->fijarTasa('1.25000000');
        $boleta = $this->boleta();
        $pago = $this->pago($boleta, '400.00');

        $this->fijarTasa('2.00000000');
        $otraBoleta = $this->boleta();

        self::assertSame('1.250000000000', $this->tasaGrabada('boletas', $boleta));
        self::assertSame('1.250000000000', $this->tasaGrabada('pagos', $pago));
        self::assertSame('2.000000000000', $this->tasaGrabada('boletas', $otraBoleta), 'la fila nueva toma la tasa nueva');
    }

    public function testEditarUnaBoletaOUnPagoNoLosVuelveACotizar(): void
    {
        $this->fijarTasa('1.25000000');
        $boleta = $this->boleta();
        $pago = $this->pago($boleta, '400.00');
        $this->fijarTasa('2.00000000');

        (new BoletaRepository())->actualizar($boleta, [
            'concepto' => 'Corregida', 'monto' => '1200.00', 'fecha_emision' => '2090-03-16', 'fecha_vencimiento' => '2090-04-16',
        ]);
        (new PagoRepository())->actualizar($pago, ['monto' => '450.00', 'fecha_pago' => '2090-03-21', 'metodo' => 'tarjeta']);

        self::assertSame('1.250000000000', $this->tasaGrabada('boletas', $boleta));
        self::assertSame('1.250000000000', $this->tasaGrabada('pagos', $pago));
    }

    public function testUnaTasaExplicitaSeRespeta(): void
    {
        $this->fijarTasa('1.25000000');
        $stmt = Database::connection()->prepare(
            'INSERT INTO boletas (cliente_id, concepto, monto, moneda_codigo, fecha_emision, fecha_vencimiento, tasa_a_usd)
             VALUES (:c, :concepto, 100, :moneda, :e, :v, 0.5) RETURNING id'
        );
        $stmt->execute([':c' => $this->clienteId, ':concepto' => 'Con su propia tasa', ':moneda' => $this->moneda, ':e' => '2090-03-15', ':v' => '2090-04-15']);

        self::assertSame('0.500000000000', $this->tasaGrabada('boletas', (int) $stmt->fetchColumn()));
    }

    public function testLaTasaGrabadaTieneQueSerPositiva(): void
    {
        foreach (['boletas', 'pagos', 'notas_credito'] as $tabla) {
            foreach (['0', '-1'] as $tasa) {
                try {
                    Database::transaccion(fn (): bool => $this->insertarConTasa($tabla, $tasa));
                    self::fail("{$tabla} aceptaba la tasa {$tasa}");
                } catch (PDOException $e) {
                    self::assertSame('23514', (string) $e->getCode(), "{$tabla} con la tasa {$tasa}: check_violation");
                }
            }
        }
    }

    private function insertarConTasa(string $tabla, string $tasa): bool
    {
        $db = Database::connection();
        $boleta = $this->boleta();
        $sql = match ($tabla) {
            'boletas' => "INSERT INTO boletas (cliente_id, concepto, monto, moneda_codigo, fecha_emision, fecha_vencimiento, tasa_a_usd)
                          VALUES ({$this->clienteId}, 'x', 10, '{$this->moneda}', '2090-03-15', '2090-04-15', {$tasa})",
            'pagos' => "INSERT INTO pagos (boleta_id, cliente_id, monto, moneda_codigo, fecha_pago, metodo, tasa_a_usd)
                        VALUES ({$boleta}, {$this->clienteId}, 10, '{$this->moneda}', '2090-03-20', 'efectivo', {$tasa})",
            default => "INSERT INTO notas_credito (boleta_id, cliente_id, monto, moneda_codigo, fecha, motivo, tasa_a_usd)
                        VALUES ({$boleta}, {$this->clienteId}, 10, '{$this->moneda}', '2090-03-25', 'x', {$tasa})",
        };

        return $db->exec($sql) !== false;
    }

    public function testUnaMonedaQueNoExisteSigueDandoElErrorDeLaClaveForanea(): void
    {
        try {
            Database::transaccion(fn (): int => (new BoletaRepository())->crear([
                'cliente_id' => $this->clienteId, 'concepto' => 'x', 'monto' => '10.00', 'moneda_codigo' => 'ZZZ',
                'fecha_emision' => '2090-03-15', 'fecha_vencimiento' => '2090-04-15',
            ]));
            self::fail('una moneda que no existe no puede entrar');
        } catch (PDOException $e) {
            self::assertSame('23503', (string) $e->getCode(), 'foreign_key_violation');
        }
    }
}
