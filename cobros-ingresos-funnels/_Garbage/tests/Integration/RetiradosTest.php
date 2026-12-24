<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Repositories\Cartera\CobranzaRepository;
use App\Repositories\Catalogos\PaisRepository;
use App\Repositories\Notas\NotaCreditoRepository;

/** Lo que probaba opcionPedida(), estadoPedido() y existe(). */
final class RetiradosTest extends IntegracionTestCase
{
    public function testOpcionPedidaSoloAceptaLoQueExiste(): void
    {
        self::assertSame('todos', CobranzaRepository::opcionPedida('todos', CobranzaRepository::ALCANCES));
        self::assertSame('saldo', CobranzaRepository::opcionPedida('saldo', CobranzaRepository::ORDENES));
        self::assertSame('', CobranzaRepository::opcionPedida('', CobranzaRepository::ALCANCES));
        self::assertSame('', CobranzaRepository::opcionPedida('inventado', CobranzaRepository::ORDENES));
        self::assertSame('', CobranzaRepository::opcionPedida('todos', CobranzaRepository::ORDENES), 'una clave de otra lista no vale');
    }

    public function testEstadoPedidoSoloAceptaLosFiltrosQueExisten(): void
    {
        self::assertSame('pendientes', NotaCreditoRepository::estadoPedido('pendientes'));
        self::assertSame('devueltas', NotaCreditoRepository::estadoPedido('devueltas'));
        self::assertSame('todas', NotaCreditoRepository::estadoPedido('todas'));
        self::assertSame('', NotaCreditoRepository::estadoPedido(''));
        self::assertSame('', NotaCreditoRepository::estadoPedido('inventado'));
    }

    public function testExisteSoloParaLosCodigosDelCatalogo(): void
    {
        $repo = new PaisRepository();

        self::assertTrue($repo->existe('AR'));
        self::assertTrue($repo->existe('US'));
        foreach (['', 'ZZ', 'ar', 'ARG', 'ZZZZ', '%', "AR'--"] as $invalido) {
            self::assertFalse($repo->existe($invalido), "'{$invalido}'");
        }
    }

    public function testTodosLosPaisesDelListadoExisten(): void
    {
        $repo = new PaisRepository();

        foreach ($repo->listado() as $pais) {
            self::assertTrue($repo->existe($pais['codigo']), $pais['codigo']);
        }
    }
}
