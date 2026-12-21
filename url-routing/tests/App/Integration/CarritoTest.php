<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use Tests\Support\PruebaDeSitio;

/**
 * El carrito y la compra del POS: agregar, actualizar, vaciar, monedas y existencias.
 * Extremo a extremo, como PagesTest: ver PruebaDeSitio.
 */
class CarritoTest extends PruebaDeSitio
{
    public function testCheckoutPlacesTheOrderAndOnlyItsSessionCanOpenIt(): void
    {
        $db = new Database('sqlite:' . self::$dir . '/pos.sqlite');
        $direccion = 'Calle Prueba 123, Guadalajara, JAL 44100, MX';
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'SUD-RO-M', 'cantidad' => '2'], $sid, $token);

        try {
            $this->assertSame(303, $this->post(self::POS, '/p/1/', ['direccion' => $direccion], $sid, $token)[0]);
            $this->assertSame(200, $this->get(self::POS, '/p/2/', 'GET', '', $sid)[0]);
            [, $confirmar] = $this->get(self::POS, '/p/3/', 'GET', '', $sid);
            $this->assertStringContainsString($direccion, $confirmar);
            $this->assertStringContainsString('Confirmar compra', $confirmar);

            $this->assertSame(303, $this->post(self::POS, '/p/3/', [], $sid, $token)[0]);

            $orden = $db->fetchOne('SELECT id, codigo, estado FROM ordenes WHERE direccion_envio = ?', [$direccion]);
            $this->assertNotNull($orden);
            $this->assertSame('pendiente', $orden['estado']);
            $this->assertMatchesRegularExpression('/^[1-9]\d{15}$/', (string)$orden['codigo']);
            $this->assertSame(6, (int)$db->fetchValue("SELECT stock FROM variantes WHERE sku = 'SUD-RO-M'"), '8 - 2');
            $this->assertSame(2, (int)$db->fetchValue('SELECT cantidad FROM orden_items WHERE orden_id = ?', [$orden['id']]));

            [$codigo, $pagina] = $this->get(self::POS, "/{$orden['codigo']}/", 'GET', '', $sid);
            $this->assertSame(200, $codigo, 'the session that placed it');
            $this->assertStringContainsString($direccion, $pagina);
            $this->assertStringContainsString('¡Gracias!', $pagina);
            $this->assertStringContainsString('El carrito está vacío.', $this->get(self::POS, '/c/', 'GET', '', $sid)[1]);
            $this->assertSame(404, $this->get(self::POS, "/{$orden['codigo']}/")[0], 'anyone else');
        } finally {
            $db->execute("UPDATE variantes SET stock = 8 WHERE sku = 'SUD-RO-M'");
            $ids = 'SELECT id FROM ordenes WHERE direccion_envio = ?';
            $db->execute("DELETE FROM orden_eventos WHERE orden_id IN ({$ids})", [$direccion]);
            $db->execute("DELETE FROM orden_items WHERE orden_id IN ({$ids})", [$direccion]);
            $db->execute('DELETE FROM ordenes WHERE direccion_envio = ?', [$direccion]);
        }
    }

    public function testCheckoutStepsNeedAnAddressFirst(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, $token);

        $this->assertSame(303, $this->get(self::POS, '/p/2/', 'GET', '', $sid)[0]);
        $this->assertSame(303, $this->post(self::POS, '/p/3/', [], $sid, $token)[0], 'no order without an address');
        $this->assertSame(400, $this->post(self::POS, '/p/1/', ['direccion' => 'corta'], $sid, $token)[0]);
        $this->assertSame(403, $this->post(self::POS, '/p/1/', ['direccion' => 'Calle Prueba 123, Ciudad'], $sid, 'otro-token')[0]);
    }

    public function testCartStartsEmpty(): void
    {
        [$codigo, $body] = $this->get(self::POS, '/c/');

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('El carrito está vacío.', $body);
    }

    public function testAddingToCartShowsItInTheCart(): void
    {
        [$sid, $token] = $this->primeSession();

        [$codigo] = $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '2'], $sid, $token);
        $this->assertSame(303, $codigo); // redirects to /c/ (not observable here: see Support/request.php)

        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertStringContainsString('Camiseta básica', $body);
        $this->assertStringContainsString('CAM-AZ-M', $body);
        $this->assertStringContainsString('$398.00 MXN', $body); // 2 x $199.00, subtotal and total both
    }

    public function testAddingTwiceAccumulatesButClampsToStock(): void
    {
        [$sid, $token] = $this->primeSession();

        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '2'], $sid, $token);
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '3'], $sid, $token);
        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertMatchesRegularExpression('/name="cantidad"[^>]*value="5"/', $body);

        // CAM-AZ-M has 30 in stock (see seed data); asking for far more clamps instead of erroring.
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '999'], $sid, $token);
        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertMatchesRegularExpression('/name="cantidad"[^>]*value="30"/', $body);
    }

    public function testActualizarChangesQuantityAndQuitarRemovesTheLine(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, $token);

        [$codigo] = $this->post(self::POS, '/c/2/', ['sku' => 'CAM-AZ-M', 'cantidad' => '4'], $sid, $token);
        $this->assertSame(303, $codigo);
        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertStringContainsString('$796.00 MXN', $body); // 4 x $199.00

        $this->post(self::POS, '/c/3/', ['sku' => 'CAM-AZ-M'], $sid, $token);
        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertStringContainsString('El carrito está vacío.', $body);
    }

    public function testVaciarEmptiesTheWholeCart(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, $token);
        $this->post(self::POS, '/c/1/', ['sku' => 'GOR-AZ', 'cantidad' => '1'], $sid, $token);

        $this->post(self::POS, '/c/4/', [], $sid, $token);

        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertStringContainsString('El carrito está vacío.', $body);
    }

    public function testAgregarRejectsAnUnknownOrSoldOutSku(): void
    {
        [$sid, $token] = $this->primeSession();

        $this->assertSame(400, $this->post(self::POS, '/c/1/', ['sku' => 'NO-EXISTE', 'cantidad' => '1'], $sid, $token)[0]);
        // CAM-BL-L has 0 in stock.
        $this->assertSame(400, $this->post(self::POS, '/c/1/', ['sku' => 'CAM-BL-L', 'cantidad' => '1'], $sid, $token)[0]);
    }

    public function testCartMutationsRequireAValidCsrfTokenAndPost(): void
    {
        // No token at all.
        $sinToken = http_build_query(['sku' => 'CAM-AZ-M', 'cantidad' => '1']);
        $this->assertSame(403, $this->get(self::POS, '/c/1/', 'POST', $sinToken)[0]);

        [$sid, $token] = $this->primeSession();

        // Wrong token, valid session and method.
        $this->assertSame(403, $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, 'no-es-el-token')[0]);

        // GET instead of POST, even with a valid token: the URL exists, but only for POST.
        $conToken = http_build_query(['sku' => 'CAM-AZ-M', 'cantidad' => '1', 'csrf_token' => $token]);
        $this->assertSame(405, $this->get(self::POS, '/c/1/', 'GET', $conToken, $sid)[0]);
        foreach (['/c/2/', '/c/3/', '/c/4/'] as $uri) {
            $this->assertSame(405, $this->get(self::POS, $uri)[0], $uri);
        }
        $this->assertSame(405, $this->get(self::GENEALOGIA, '/6128473101/5/', 'PUT')[0], 'the viva page takes GET and POST');
    }

    /** Runs $work with the POS database changed by $sql, then undoes it with $restore. */
    private function conCambioEnPos(string $sql, string $restore, callable $work): void
    {
        $db = new Database('sqlite:' . self::$dir . '/pos.sqlite');
        $db->execute($sql);
        try {
            $work();
        } finally {
            $db->execute($restore);
        }
    }

    public function testCartTotalsEachCurrencySeparately(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, $token);
        $this->post(self::POS, '/c/1/', ['sku' => 'GOR-AZ', 'cantidad' => '1'], $sid, $token);

        $this->conCambioEnPos(
            "UPDATE productos SET moneda = 'USD' WHERE id = 81372049",
            "UPDATE productos SET moneda = 'MXN' WHERE id = 81372049",
            function () use ($sid): void {
                [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
                $this->assertStringContainsString('Total MXN', $body);
                $this->assertStringContainsString('Total USD', $body);
                $this->assertStringContainsString('$249.00 USD', $body);
                $this->assertStringNotContainsString('$448.00', $body, '199 MXN + 249 USD must not be added together');
            }
        );
    }

    public function testDeactivatedProductLeavesTheCart(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, $token);

        $this->conCambioEnPos(
            'UPDATE productos SET activo = 0 WHERE id = 81372047',
            'UPDATE productos SET activo = 1 WHERE id = 81372047',
            function () use ($sid, $token): void {
                $this->assertSame(303, $this->post(self::POS, '/c/2/', ['sku' => 'CAM-AZ-M', 'cantidad' => '3'], $sid, $token)[0]);
                [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
                $this->assertStringContainsString('El carrito está vacío.', $body);
            }
        );
    }

    public function testCartClampsToStockThatDroppedAfterAdding(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '5'], $sid, $token);

        $this->conCambioEnPos(
            "UPDATE variantes SET stock = 2 WHERE sku = 'CAM-AZ-M'",
            "UPDATE variantes SET stock = 30 WHERE sku = 'CAM-AZ-M'",
            function () use ($sid): void {
                [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
                $this->assertMatchesRegularExpression('/name="cantidad"[^>]*value="2"/', $body);
                $this->assertStringContainsString('$398.00 MXN', $body); // 2 x $199.00, not 5
            }
        );
    }

    public function testArrayInputsAreRejectedNotErrors(): void
    {
        [$sid, $token] = $this->primeSession();

        // get() also fails on any PHP warning, e.g. "Array to string conversion".
        $tokenArray = http_build_query(['sku' => 'CAM-AZ-M', 'csrf_token' => [$token]]);
        $this->assertSame(403, $this->get(self::POS, '/c/1/', 'POST', $tokenArray, $sid)[0]);
        $this->assertSame(400, $this->post(self::POS, '/c/1/', ['sku' => ['CAM-AZ-M']], $sid, $token)[0]);
    }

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

    public function testActualizarRejectsANonNumericQuantityInsteadOfSilentlyRemovingTheLine(): void
    {
        [$sid, $token] = $this->primeSession();
        $this->post(self::POS, '/c/1/', ['sku' => 'CAM-AZ-M', 'cantidad' => '1'], $sid, $token);

        $this->assertSame(400, $this->post(self::POS, '/c/2/', ['sku' => 'CAM-AZ-M', 'cantidad' => 'abc'], $sid, $token)[0]);

        [, $body] = $this->get(self::POS, '/c/', 'GET', '', $sid);
        $this->assertStringContainsString('CAM-AZ-M', $body); // line was not touched
    }
}
