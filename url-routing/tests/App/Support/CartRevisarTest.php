<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Dominio\Cart;
use Tests\Support\PruebaDeCart;

/**
 * Cart::revisar(): what is left of the lines when a variant is gone, short or sold out.
 */
class CartRevisarTest extends PruebaDeCart
{
    /**
     * PHP vuelve int la clave «12345»: un SKU que es un código de barras llegaba a quitar()/actualizar() como int y,
     * con strict_types, era un TypeError (un 500 en /c/ y /p/) justo cuando la variante se desactivaba o se agotaba.
     */
    public function testRevisarDropsALineWhoseNumericSkuNoLongerExists(): void
    {
        $carrito = new Cart();
        $carrito->actualizar('7501031311309', 2);

        [$lineas, $totales] = $carrito->revisar([]);

        $this->assertSame([], $lineas);
        $this->assertSame([], $totales);
        $this->assertTrue($carrito->estaVacio());
    }

    public function testRevisarCutsANumericSkuDownToTheStockLeft(): void
    {
        $carrito = new Cart();
        $carrito->actualizar('12345', 5);

        [$lineas, $totales] = $carrito->revisar(['12345' => self::variante(2)]);

        $this->assertSame(2, $lineas[0]['cantidad']);
        $this->assertSame(2000, $lineas[0]['subtotal_centavos']);
        $this->assertSame(['MXN' => 2000], $totales);
        $this->assertSame(2, $carrito->cantidadDe('12345'));
    }

    public function testRevisarDropsANumericSkuWhoseVariantIsInactiveOrSoldOut(): void
    {
        $carrito = new Cart();
        $carrito->actualizar('12345', 1);
        $carrito->actualizar('67890', 1);

        [$lineas] = $carrito->revisar(['12345' => self::variante(3, activo: false), '67890' => self::variante(0)]);

        $this->assertSame([], $lineas);
        $this->assertTrue($carrito->estaVacio());
    }

    public function testSkusAreStringsEvenWhenTheyAreNumbers(): void
    {
        $carrito = new Cart();
        $carrito->actualizar('12345', 1);
        $carrito->actualizar('CAM-AZ-S', 1);

        $this->assertSame(['12345', 'CAM-AZ-S'], $carrito->skus());
    }
}
