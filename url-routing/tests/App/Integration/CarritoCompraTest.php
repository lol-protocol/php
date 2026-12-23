<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** La compra: redirige con un aviso si el carrito está vacío o mezcla monedas, y se muestra con una sola. */
final class CarritoCompraTest extends PruebaDeCarrito
{

    public function testCheckoutRedirectsWithAFlashWhenTheCartIsEmpty(): void
    {
        [$sid] = $this->primeSession();

        [$codigo] = $this->get(self::POS, '/p/', 'GET', '', $sid);
        $this->assertSame(303, $codigo);

        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertStringContainsString('Tu carrito está vacío.', $body);
    }

    public function testCheckoutRedirectsWithAFlashWhenTheCartMixesCurrencies(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, $token);
        $this->post(self::POS, '/c/1/', ['sku' => 'GOR-AZ', 'cantidad' => '1'], $sid, $token);

        $this->conCambioEnPos(
            "UPDATE productos SET moneda = 'USD' WHERE id = 81372049",
            "UPDATE productos SET moneda = 'MXN' WHERE id = 81372049",
            function () use ($sid): void {
                [$codigo] = $this->get(self::POS, '/p/', 'GET', '', $sid);
                $this->assertSame(303, $codigo);

                [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
                $this->assertStringContainsString('distintas monedas', $body);
            }
        );
    }

    public function testCheckoutRendersWhenTheCartHasItemsInOneCurrency(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, $token);

        [$codigo] = $this->get(self::POS, '/p/', 'GET', '', $sid);
        $this->assertSame(200, $codigo);
    }

    public function testAgregarFlashesAMessageWhenTheQuantityIsClampedToStock(): void
    {
        [$sid, $token] = $this->primeSession();

        // CAM-AZ-M has 30 in stock (see seed data); asking for more clamps and flashes.
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '999'], $sid, $token);

        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertStringContainsString('no hay suficiente stock', $body);
    }

    public function testActualizarSaysWhenTheQuantityIsClampedToStock(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, $token);
        $this->post(self::POS, '/c/2/', ['sku' => 'CAM-AZ-M', 'cantidad' => '999'], $sid, $token);

        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertStringContainsString('no hay suficiente stock', $body);
    }

    public function testAskingForMoreThanTheMaximumPerProductSaysSo(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->conCambioEnPos(
            "UPDATE variantes SET stock = 500 WHERE sku = 'CAM-AZ-M'",
            "UPDATE variantes SET stock = 30 WHERE sku = 'CAM-AZ-M'",
            function () use ($sid, $token): void {
                $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '150'], $sid, $token);

                [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
                $this->assertStringContainsString('el máximo por producto es 99', $body);
            }
        );
    }
}
