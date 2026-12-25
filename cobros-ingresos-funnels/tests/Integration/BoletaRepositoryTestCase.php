<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;

/** Lo que comparten las pruebas de boletas: el cliente #1 del seed y cómo crearle una boleta. */
abstract class BoletaRepositoryTestCase extends IntegracionTestCase
{
    /** @return array<string, mixed> */
    protected function clienteUno(): array
    {
        $cliente = (new ClienteRepository())->porId(1);
        self::assertNotNull($cliente, 'este test asume que el cliente #1 existe (lo trae el seed)');
        return $cliente;
    }

    /** @param array<string, mixed> $cliente */
    protected function crearBoleta(array $cliente, string $emision, string $vencimiento, float $monto = 100, string $concepto = 'Boleta de prueba'): int
    {
        return (new BoletaRepository())->crear([
            'cliente_id' => 1,
            'concepto' => $concepto,
            'monto' => $monto,
            'moneda_codigo' => $cliente['moneda_codigo'],
            'fecha_emision' => $emision,
            'fecha_vencimiento' => $vencimiento,
        ]);
    }
}
