<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\POS\OrdenRepository;
use App\Repositories\POS\SitemapRepository;
use App\Repositories\POS\SinStock;
use App\Repositories\UsuarioRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabases;

/** Repositorios del POS: cambiar el estado de una orden, las existencias, el sitemap, el código público y las listas de deseos. */
final class PosEstadosRepositoriesTest extends PruebaDePosRepositories
{

    #[DataProvider('drivers')]
    public function testCambiarEstadoRefusesAnUnknownStateAndAMissingOrder(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'pos', seed: true);
        $repo = new OrdenRepository($db);
        $orden = $repo->crear(['CAM-AZ-M' => 1], 'Calle Prueba 123, Ciudad', 1);

        $this->assertFalse($repo->cambiarEstado(999999, 'pagada'));
        $this->assertSame(0, (int)$db->fetchValue('SELECT COUNT(*) FROM orden_eventos WHERE orden_id = 999999'));

        try {
            $repo->cambiarEstado($orden['id'], 'volando');
            $this->fail('"volando" is not a state');
        } catch (\InvalidArgumentException) {
            $this->assertSame('pendiente', $repo->find($orden['id'])['estado']);
        }
    }

    #[DataProvider('drivers')]
    public function testCrearChangesNothingWhenALineIsOutOfStock(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'pos', seed: true);
        $ordenes = (int)$db->fetchValue('SELECT COUNT(*) FROM ordenes');

        try {
            // The first line could be sold; the second can't, so neither is.
            (new OrdenRepository($db))->crear(['CAM-AZ-M' => 2, 'SUD-AZ-L' => 4], 'Calle Prueba 123, Ciudad', 1);
            $this->fail('SUD-AZ-L has 3 in stock');
        } catch (SinStock $e) {
            $this->assertStringContainsString('Azul marino / L', $e->nombre);
        }

        $this->assertSame(30, (int)$db->fetchValue("SELECT stock FROM variantes WHERE sku = 'CAM-AZ-M'"), 'rolled back');
        $this->assertSame($ordenes, (int)$db->fetchValue('SELECT COUNT(*) FROM ordenes'));
    }

    #[DataProvider('drivers')]
    public function testSitemapListsProductsOnSaleAndNoOrders(string $driver): void
    {
        $repo = new SitemapRepository($this->db($driver));

        $this->assertSame(['8', '7', '6', '5', '4'], $repo->tipos());
        $productos = $repo->claves('8', 1);
        $this->assertContains('81372047', $productos);
        $this->assertNotContains('81372050', $productos, 'discontinued');
        $this->assertSame(count($productos), $repo->cuantas('8'));
    }

    #[DataProvider('drivers')]
    public function testOrdenPorCodigoUsesThePublicCodeNotTheRowId(string $driver): void
    {
        $repo = new OrdenRepository($this->db($driver));

        $this->assertSame(8137204719000, (int)$repo->porCodigo(4821937065182734)['id']);
        $this->assertNull($repo->porCodigo(8137204719000), 'a row id is not a code');
    }

    #[DataProvider('drivers')]
    public function testUsuarioDeseosAndDirecciones(string $driver): void
    {
        $repo = new UsuarioRepository($this->db($driver));

        $this->assertSame([self::SUDADERA], self::ids($repo->deseos(1)));

        $direcciones = $repo->direcciones(1);
        $this->assertSame('Casa', $direcciones[0]['alias']);
        $this->assertTrue($direcciones[0]['principal']);
        $this->assertFalse($direcciones[1]['principal']);
        $this->assertSame([], $repo->direcciones(2));
    }
}
