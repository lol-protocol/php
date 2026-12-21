<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use PDOException;

/**
 * Lo que la base garantiza sobre la columna de la tasa: nunca queda sin ella; ver TasaDelDiaTest.
 */
final class TasaDelDiaEsquemaTest extends TasaDelDiaTestCase
{
    /** Lo que ya existia al aplicar la migracion quedo con la tasa que su moneda tenia en ese momento. */
    public function testNingunaFilaQuedaSinTasa(): void
    {
        $db = Database::connection();
        foreach (['boletas', 'pagos', 'notas_credito'] as $tabla) {
            self::assertSame(0, (int) $db->query("SELECT COUNT(*) FROM {$tabla} WHERE tasa_a_usd IS NULL OR tasa_a_usd <= 0")->fetchColumn(), $tabla);
        }
    }

    public function testLaColumnaNoSePuedeDejarEnNull(): void
    {
        $this->fijarTasa('1.25000000');
        $boleta = $this->boleta();

        try {
            Database::transaccion(fn (): bool => Database::connection()->prepare('UPDATE boletas SET tasa_a_usd = NULL WHERE id = :id')->execute([':id' => $boleta]));
            self::fail('la tasa grabada no puede borrarse');
        } catch (PDOException $e) {
            self::assertSame('23502', (string) $e->getCode(), 'not_null_violation');
        }
        self::assertSame('1.250000000000', $this->tasaGrabada('boletas', $boleta));
    }

    /** El seed y los scripts insertan con SQL directo: tambien quedan cotizados, sin acordarse de nada. */
    public function testUnInsertDirectoSinTasaTambienQuedaCotizado(): void
    {
        $this->fijarTasa('1.25000000');
        $stmt = Database::connection()->prepare(
            'INSERT INTO pagos (cliente_id, monto, moneda_codigo, fecha_pago, metodo)
             VALUES (:c, 50, :moneda, :f, :m) RETURNING id'
        );
        $stmt->execute([':c' => $this->clienteId, ':moneda' => $this->moneda, ':f' => '2090-03-20', ':m' => 'efectivo']);

        self::assertSame('1.250000000000', $this->tasaGrabada('pagos', (int) $stmt->fetchColumn()));
    }
}
