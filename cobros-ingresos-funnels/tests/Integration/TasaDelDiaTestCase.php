<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Pagos\PagoRepository;

/**
 * Lo que comparten las pruebas de la tasa del día: una moneda sin movimientos, un cliente de prueba y los ayudantes para cargar boletas y pagos y leer la tasa grabada.
 */
abstract class TasaDelDiaTestCase extends IntegracionTestCase
{
    protected string $moneda;

    protected int $clienteId;

    protected function setUp(): void
    {
        parent::setUp();
        $moneda = Database::connection()->query(
            "SELECT m.codigo FROM monedas m
             WHERE m.codigo <> 'USD'
               AND NOT EXISTS (SELECT 1 FROM boletas b WHERE b.moneda_codigo = m.codigo)
               AND NOT EXISTS (SELECT 1 FROM pagos p WHERE p.moneda_codigo = m.codigo)
               AND NOT EXISTS (SELECT 1 FROM notas_credito n WHERE n.moneda_codigo = m.codigo)
             ORDER BY m.codigo LIMIT 1"
        )->fetchColumn();
        self::assertIsString($moneda, 'hace falta una moneda del catalogo sin movimientos');
        $this->moneda = $moneda;

        $this->clienteId = (new ClienteRepository())->crear([
            'nombre' => 'Cliente de la tasa del dia',
            'email' => 'tasa-' . uniqid('', true) . '@example.com',
            'segmento' => 'general',
            'fecha_alta' => '2091-02-01',
            'pais_codigo' => 'AR',
            'ciudad' => 'Ciudad de la tasa del dia',
            'idioma' => 'Espanol',
            'genero' => 'No especifica',
            'fecha_nacimiento' => '1990-05-05',
        ]);
    }

    protected function fijarTasa(string $tasa): void
    {
        Database::connection()->prepare('UPDATE monedas SET tasa_a_usd = :tasa WHERE codigo = :codigo')
            ->execute([':tasa' => $tasa, ':codigo' => $this->moneda]);
    }

    protected function boleta(string $monto = '1000.00', string $emision = '2090-03-15', string $vencimiento = '2090-04-15'): int
    {
        return (new BoletaRepository())->crear([
            'cliente_id' => $this->clienteId,
            'concepto' => 'Boleta de la tasa del dia',
            'monto' => $monto,
            'moneda_codigo' => $this->moneda,
            'fecha_emision' => $emision,
            'fecha_vencimiento' => $vencimiento,
        ]);
    }

    protected function pago(?int $boletaId, string $monto, string $fecha = '2090-03-20', string $metodo = 'transferencia'): int
    {
        return (new PagoRepository())->crear([
            'boleta_id' => $boletaId,
            'cliente_id' => $this->clienteId,
            'monto' => $monto,
            'moneda_codigo' => $this->moneda,
            'fecha_pago' => $fecha,
            'metodo' => $metodo,
        ]);
    }

    protected function tasaGrabada(string $tabla, int $id): string
    {
        // El nombre de la tabla es siempre uno de los tres que fija cada test.
        $stmt = Database::connection()->prepare("SELECT tasa_a_usd FROM {$tabla} WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return (string) $stmt->fetchColumn();
    }
}
