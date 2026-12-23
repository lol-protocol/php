<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\POS\OrdenRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeOrdenReintentos;

/**
 * Creating an order: a clash of id or code is retried, one that does not end gives up, and other errors are not retried.
 */
class OrdenReintentosChoquesTest extends PruebaDeOrdenReintentos
{
    public function testUnChoqueDeIdOCodigoSeReintentaYElSegundoIntentoLoLogra(): void
    {
        $intentos = 0;
        $db = $this->catalogoQueFalla('UNIQUE constraint failed: ordenes.id', 1, $intentos);
        $ordenes = (int)$db->fetchValue('SELECT COUNT(*) FROM ordenes');

        $orden = (new OrdenRepository($db))->crear(['CAM-AZ-M' => 2], 'Calle Prueba 123, Ciudad', 1);

        $this->assertSame(2, $intentos, 'the first INSERT clashed, the second went through');
        $this->assertSame($ordenes + 1, (int)$db->fetchValue('SELECT COUNT(*) FROM ordenes'), 'one order, not one per attempt');
        $this->assertSame(28, (int)$db->fetchValue("SELECT stock FROM variantes WHERE sku = 'CAM-AZ-M'"), 'the stock went down once, not once per attempt');
        $this->assertMatchesRegularExpression('/^[1-9]\d{15}$/', $orden['codigo']);
    }

    public function testElChoqueDelCodigoTambienSeReintenta(): void
    {
        $intentos = 0;
        $db = $this->catalogoQueFalla('UNIQUE constraint failed: ordenes.codigo', 2, $intentos);

        (new OrdenRepository($db))->crear(['CAM-AZ-M' => 1], 'Calle Prueba 123, Ciudad', 1);

        $this->assertSame(3, $intentos);
    }

    public function testUnChoqueQueNoSeVaAcabandoSeRindeAlTercerIntento(): void
    {
        $intentos = 0;
        $db = $this->catalogoQueFalla('UNIQUE constraint failed: ordenes.id', 99, $intentos);

        try {
            (new OrdenRepository($db))->crear(['CAM-AZ-M' => 2], 'Calle Prueba 123, Ciudad', 1);
            $this->fail('after three attempts the error goes on');
        } catch (\PDOException $e) {
            $this->assertStringContainsString('ordenes.id', $e->getMessage());
        }

        $this->assertSame(3, $intentos);
        $this->assertSame(30, (int)$db->fetchValue("SELECT stock FROM variantes WHERE sku = 'CAM-AZ-M'"), 'nothing was left half done');
    }

    /** @return array<string, array{string}> */
    public static function erroresQueNoSonElChoque(): array
    {
        return [
            'un CHECK' => ['CHECK constraint failed: cantidad > 0'],
            'una llave foránea' => ['FOREIGN KEY constraint failed'],
            'un NOT NULL' => ['NOT NULL constraint failed: ordenes.moneda'],
        ];
    }

    #[DataProvider('erroresQueNoSonElChoque')]
    public function testUnErrorQueNoEsElChoqueNoSeReintenta(string $mensaje): void
    {
        $intentos = 0;
        $db = $this->catalogoQueFalla($mensaje, 99, $intentos);

        try {
            (new OrdenRepository($db))->crear(['CAM-AZ-M' => 2], 'Calle Prueba 123, Ciudad', 1);
            $this->fail('it must fail');
        } catch (\PDOException $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());
        }

        $this->assertSame(1, $intentos, 'asking again would fail the same way');
    }
}
