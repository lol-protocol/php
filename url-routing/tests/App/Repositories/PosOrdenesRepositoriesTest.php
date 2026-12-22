<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\POS\OrdenRepository;
use App\Repositories\POS\ProductoRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabases;

/** Repositorios del POS: las líneas de una orden, buscar productos, hacer un pedido y el orden de sus eventos. */
final class PosOrdenesRepositoriesTest extends PruebaDePosRepositories
{

    #[DataProvider('drivers')]
    public function testOrdenItemsTrackingAndOwnerListing(string $driver): void
    {
        $repo = new OrdenRepository($this->db($driver));

        $orden = $repo->find(8137204719000);
        $this->assertSame(1, (int)$orden['usuario_id']);

        $items = $repo->items(8137204719000);
        $this->assertSame(
            (int)$orden['total_centavos'],
            array_sum(array_map('intval', array_column($items, 'subtotal_centavos'))),
            'Line items add up to the stored total'
        );

        $this->assertSame(['pagada', 'enviada'], array_column($repo->eventos(8137204719000), 'estado'));
        $this->assertSame([8137204719000], self::ids($repo->deUsuario(1)));
        $this->assertSame([4821937065182734], array_map('intval', array_column($repo->deUsuario(1), 'codigo')));
    }

    #[DataProvider('drivers')]
    public function testProductSearchIgnoresAccentsAndCase(string $driver): void
    {
        $repo = new ProductoRepository($this->db($driver));

        foreach (['basica', 'BÁSICA', 'Basica'] as $texto) {
            $this->assertContains('Camiseta básica', array_column($repo->buscar($texto), 'nombre'), $texto);
        }
    }

    #[DataProvider('drivers')]
    public function testCrearPlacesTheOrderAndTakesTheStock(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'pos', seed: true);
        $repo = new OrdenRepository($db);

        $orden = $repo->crear(['CAM-AZ-M' => 2, 'GOR-AZ' => 1], 'Calle Prueba 123, Ciudad', 1);

        $this->assertMatchesRegularExpression('/^[1-9]\d{15}$/', $orden['codigo']);
        $guardada = $repo->porCodigo((int)$orden['codigo']);
        $this->assertSame('pendiente', $guardada['estado']);
        $this->assertSame(2 * 19900 + 24900, (int)$guardada['total_centavos']);
        $this->assertSame(['CAM-AZ-M', 'GOR-AZ'], array_column($repo->items($orden['id']), 'sku'));
        $this->assertSame(['pendiente'], array_column($repo->eventos($orden['id']), 'estado'));
        $this->assertSame(28, (int)$db->fetchValue("SELECT stock FROM variantes WHERE sku = 'CAM-AZ-M'"));
    }

    /** Dos pasos de la misma orden en el mismo segundo: la hora no los distingue, el número sí. */
    #[DataProvider('drivers')]
    public function testEventsOfTheSameSecondKeepTheOrderTheyWereAdded(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'pos', seed: true);
        $repo = new OrdenRepository($db);
        $orden = $repo->crear(['CAM-AZ-M' => 1], 'Calle Prueba 123, Ciudad', 1);

        $repo->agregarEvento($orden['id'], 'pagada', 'Pago confirmado.', '2026-10-30 12:00:00');
        $repo->agregarEvento($orden['id'], 'enviada', null, '2026-10-30 12:00:00');
        $repo->agregarEvento($orden['id'], 'entregada', 'En la puerta.', '2026-10-30 12:00:00');

        $this->assertSame(['pendiente', 'pagada', 'enviada', 'entregada'], array_column($repo->eventos($orden['id']), 'estado'));
        $this->assertSame([1, 2, 3, 4], array_map('intval', array_column($db->fetchAll('SELECT orden FROM orden_eventos WHERE orden_id = ? ORDER BY orden', [$orden['id']]), 'orden')));
    }

    #[DataProvider('drivers')]
    public function testCambiarEstadoMovesTheOrderAndAnotaElPaso(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'pos', seed: true);
        $repo = new OrdenRepository($db);
        $orden = $repo->crear(['CAM-AZ-M' => 1], 'Calle Prueba 123, Ciudad', 1);

        $this->assertTrue($repo->cambiarEstado($orden['id'], 'pagada', 'Pago confirmado.'));
        $this->assertTrue($repo->cambiarEstado($orden['id'], 'enviada', null, 'GUIA-123'));

        $guardada = $repo->find($orden['id']);
        $this->assertSame('enviada', $guardada['estado']);
        $this->assertSame('GUIA-123', $guardada['numero_guia']);
        $this->assertSame(['pendiente', 'pagada', 'enviada'], array_column($repo->eventos($orden['id']), 'estado'));
        $this->assertSame('Pago confirmado.', $repo->eventos($orden['id'])[1]['detalle']);
    }
}
