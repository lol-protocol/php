<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\POS\OrdenRepository;
use App\Repositories\POS\SinStock;
use Tests\Support\PruebaDeOrdenReintentos;
use Tests\Support\TestDatabases;

/**
 * Creating an order: an impossible one is refused before touching the stock, and what is missing stays missing.
 */
class OrdenReintentosTest extends PruebaDeOrdenReintentos
{
    /**
     * What could never be an order. One database per engine for all the cases: the stock must come out the
     * same after each, and every PostgreSQL database a test opens stays connected until the run ends.
     *
     * @return array<string, array<string, int>>
     */
    public static function ordenesImposibles(): array
    {
        return [
            'sin líneas' => [],
            'cantidad cero' => ['CAM-AZ-M' => 0],
            'cantidad negativa' => ['CAM-AZ-M' => -3],
            'una buena y una negativa' => ['GOR-AZ' => 1, 'CAM-AZ-M' => -3],
        ];
    }

    public function testUnaOrdenImposibleSeRechazaAntesDeTocarElStock(): void
    {
        foreach (self::drivers() as [$driver]) {
            $db = TestDatabases::fresh($driver, 'pos', seed: true);
            $stock = $db->fetchAll('SELECT sku, stock FROM variantes ORDER BY sku');
            $ordenes = (int)$db->fetchValue('SELECT COUNT(*) FROM ordenes');

            foreach (self::ordenesImposibles() as $caso => $items) {
                try {
                    (new OrdenRepository($db))->crear($items, 'Calle Prueba 123, Ciudad', 1);
                    $this->fail("{$driver}: {$caso} must be refused");
                } catch (\InvalidArgumentException) {
                }

                $this->assertSame($stock, $db->fetchAll('SELECT sku, stock FROM variantes ORDER BY sku'), "{$driver}: {$caso}: stock untouched");
                $this->assertSame($ordenes, (int)$db->fetchValue('SELECT COUNT(*) FROM ordenes'), "{$driver}: {$caso}: no order was placed");
            }
        }
    }

    public function testUnUsuarioQueNoExisteFallaUnaSolaVezEnSQLite(): void
    {
        $intentos = 0;
        $db = $this->catalogoQueFalla(null, 0, $intentos);

        try {
            (new OrdenRepository($db))->crear(['CAM-AZ-M' => 2], 'Calle Prueba 123, Ciudad', 999999);
            $this->fail('the user does not exist');
        } catch (\PDOException $e) {
            $this->assertStringContainsString('FOREIGN KEY', $e->getMessage());
        }

        $this->assertSame(1, $intentos, 'SQLite words every constraint 23000: this one must not be asked again either');
        $this->assertSame(30, (int)$db->fetchValue("SELECT stock FROM variantes WHERE sku = 'CAM-AZ-M'"));
    }

    public function testSinStockSigueSiendoSinStock(): void
    {
        $db = TestDatabases::fresh('sqlite', 'pos', seed: true);

        $this->expectException(SinStock::class);
        (new OrdenRepository($db))->crear(['SUD-AZ-L' => 4], 'Calle Prueba 123, Ciudad', 1);
    }
}
