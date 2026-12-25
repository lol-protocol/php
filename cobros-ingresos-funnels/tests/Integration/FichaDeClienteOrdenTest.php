<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Pagos\PagoRepository;

/** El orden de las boletas y de los pagos en la ficha de un cliente. */
final class FichaDeClienteOrdenTest extends BoletaRepositoryTestCase
{
    /**
     * La ficha del cliente lista todo su historial, lo mas reciente primero.
     * Con varias boletas el mismo dia el SQL no promete ningun orden entre
     * ellas (y puede cambiarlo entre dos cargas): a igual fecha va primero la
     * de mayor id, la cargada despues, como ya hacen las notas de credito.
     */
    public function testLaFichaDesempataPorIdLasBoletasDeLaMismaFecha(): void
    {
        $cliente = $this->clienteUno();

        $fecha = '1901-01-01';
        $repo = new BoletaRepository();
        for ($i = 0; $i < 4; $i++) {
            $this->crearBoleta($cliente, $fecha, $fecha, concepto: 'Test desempate de la ficha');
        }

        $ids = array_values(array_map(
            static fn (array $b): int => (int) $b['id'],
            array_filter($repo->porCliente(1), static fn (array $b): bool => $b['fecha_emision'] === $fecha)
        ));
        $esperado = $ids;
        rsort($esperado);

        self::assertCount(4, $ids);
        self::assertSame($esperado, $ids, 'a igual fecha, la de mayor id primero');
    }

    /** Lo mismo para los pagos de la ficha: a igual fecha, el de mayor id primero. */
    public function testLaFichaDesempataPorIdLosPagosDeLaMismaFecha(): void
    {
        $cliente = $this->clienteUno();

        $fecha = '1901-01-01';
        $repo = new PagoRepository();
        for ($i = 0; $i < 4; $i++) {
            $repo->crear([
                'boleta_id' => null,
                'cliente_id' => 1,
                'monto' => 10,
                'moneda_codigo' => $cliente['moneda_codigo'],
                'fecha_pago' => $fecha,
                'metodo' => 'efectivo',
            ]);
        }

        $ids = array_values(array_map(
            static fn (array $p): int => (int) $p['id'],
            array_filter($repo->porCliente(1), static fn (array $p): bool => $p['fecha_pago'] === $fecha)
        ));
        $esperado = $ids;
        rsort($esperado);

        self::assertCount(4, $ids);
        self::assertSame($esperado, $ids, 'a igual fecha, el de mayor id primero');
    }
}
