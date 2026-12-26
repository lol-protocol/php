<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\POS\CatalogoRepository;
use App\Repositories\POS\ProductoRepository;
use PHPUnit\Framework\Attributes\DataProvider;

/** Repositorios del POS: productos, variantes, atributos, búsqueda y agrupaciones del catálogo. */
final class PosRepositoriesTest extends PruebaDePosRepositories
{

    #[DataProvider('drivers')]
    public function testFindProductoNormalisesActivo(string $driver): void
    {
        $repo = new ProductoRepository($this->db($driver));

        $this->assertTrue($repo->find(self::CAMISETA)['activo']);
        $this->assertSame('Camisetas', $repo->find(self::CAMISETA)['grupo_nombre']);
        $this->assertFalse($repo->find(self::DESCONTINUADA)['activo']);
        $this->assertNull($repo->find(99999999));
    }

    #[DataProvider('drivers')]
    public function testVariantesInheritProductPriceUnlessOverridden(string $driver): void
    {
        $precios = array_column(
            (new ProductoRepository($this->db($driver)))->variantes(self::SUDADERA),
            'precio_centavos',
            'sku'
        );

        $this->assertSame(['SUD-AZ-L' => 74900, 'SUD-RO-M' => 69900], array_map('intval', $precios));
    }

    #[DataProvider('drivers')]
    public function testEachVariantBringsItsOwnColorAndSize(string $driver): void
    {
        $db = $this->db($driver);
        $db->ejecutar("INSERT INTO variantes (sku, producto_id, nombre, stock) VALUES ('SUD-ZZ', ?, 'Sin datos', 1)", [self::SUDADERA]);
        $variantes = array_column((new ProductoRepository($db))->variantes(self::SUDADERA), 'atributos', 'sku');

        $this->assertSame([
            ['id' => 48213, 'tipo' => 'color', 'nombre' => 'Azul marino', 'valor' => '#1F2A44'],
            ['id' => 48302, 'tipo' => 'talla', 'nombre' => 'L', 'valor' => null],
        ], $variantes['SUD-AZ-L']);
        $this->assertSame(['Rojo', 'M'], array_column($variantes['SUD-RO-M'], 'nombre'));
        $this->assertSame([], $variantes['SUD-ZZ'], 'a variant with no attributes is still listed');
    }

    #[DataProvider('drivers')]
    public function testAtributosAndEtiquetas(string $driver): void
    {
        $repo = new ProductoRepository($this->db($driver));

        $tipos = array_count_values(array_column($repo->atributos(self::CAMISETA), 'tipo'));
        $this->assertSame(['color' => 2, 'material' => 1, 'talla' => 3], $tipos);
        $this->assertSame(['Algodón orgánico', 'Nuevo'], array_column($repo->etiquetas(self::CAMISETA), 'nombre'));
    }

    #[DataProvider('drivers')]
    public function testBuscarExcludesDiscontinuedProducts(string $driver): void
    {
        $this->assertSame(
            [self::CAMISETA],
            self::ids((new ProductoRepository($this->db($driver)))->buscar('camiseta'))
        );
    }

    #[DataProvider('drivers')]
    public function testBuscarMatchesWildcardsLiterally(string $driver): void
    {
        $repo = new ProductoRepository($this->db($driver));

        $this->assertSame([], $repo->buscar('%'), 'A bare "%" must not match every product');
        $this->assertSame([], $repo->buscar('_'));
        $this->assertCount(3, $repo->buscar(''), 'An empty query lists every active product');
    }

    #[DataProvider('drivers')]
    public function testCatalogGroupingsListOnlyActiveProducts(string $driver): void
    {
        $repo = new CatalogoRepository($this->db($driver));

        $this->assertSame('Azul marino', $repo->atributo(48213)['nombre']);
        $this->assertSame(
            [self::CAMISETA, self::GORRA, self::SUDADERA],
            self::ids($repo->productosConAtributo(48213))
        );
        $this->assertSame([self::GORRA], self::ids($repo->productosConEtiqueta(520003)));
        $this->assertSame([self::SUDADERA, self::CAMISETA], self::ids($repo->productosDeColeccion(7300001)));
    }

    #[DataProvider('drivers')]
    public function testGrupoIncludesDirectSubcategories(string $driver): void
    {
        $repo = new CatalogoRepository($this->db($driver));

        $this->assertSame('Ropa', $repo->grupo(1002)['padre_nombre']);
        $this->assertSame([1002, 1003], self::ids($repo->subgrupos(1001)));
        $this->assertSame([self::CAMISETA, self::SUDADERA], self::ids($repo->productosDeGrupo(1001)));
    }

    #[DataProvider('drivers')]
    public function testCatalogSearchRejectsUnknownType(string $driver): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new CatalogoRepository($this->db($driver)))->buscar('usuarios', 'x');
    }
}
