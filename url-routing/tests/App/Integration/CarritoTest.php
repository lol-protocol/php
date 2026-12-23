<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use Tests\Support\PruebaDeSitio;

/** El carrito y la compra del POS: la compra, el carrito vacío y agregar. Extremo a extremo, como PagesTest: ver PruebaDeSitio. */
final class CarritoTest extends PruebaDeCarrito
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
        $this->assertStringContainsString('Primero indica a dónde enviamos tu compra.', $this->get(self::POS, '/p/1/', 'GET', '', $sid)[1]);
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
}
