<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/** Las direcciones del sitio: las no canónicas redirigen, un POST nunca, y lo oculto queda fuera de los buscadores. */
final class PagesUrlsTest extends PruebaDeSitio
{

    /** @return array<string, array{string, string}> */
    public static function noCanonicas(): array
    {
        return [
            'sin barra final' => [self::GENEALOGIA, '/6128473105'],
            'mayusculas' => [self::GENEALOGIA, '/MX/JAL/'],
            'barras dobles' => [self::GENEALOGIA, '//mx//jal/'],
            'pos sin barra' => [self::POS, '/81372047'],
            'carrito en mayuscula' => [self::POS, '/C/'],
            'carrito, ruta antigua' => [self::POS, '/cart/'],
            'pago, ruta antigua' => [self::POS, '/checkout/'],
            'pago, paso antiguo' => [self::POS, '/checkout/payment/'],
        ];
    }

    /** The Location itself isn't observable here (see Support/request.php); Tests\App\Routing\CanonicaTest checks it. */
    #[DataProvider('noCanonicas')]
    public function testNonCanonicalUrlsRedirectPermanently(string $host, string $uri): void
    {
        $this->assertSame(301, $this->get($host, $uri)[0]);
    }

    public function testAMergedPersonaIdRedirectsToThePersonaThatStayed(): void
    {
        $this->assertSame(301, $this->get(self::GENEALOGIA, '/6128473188/')[0]);
        $this->assertSame(301, $this->get(self::GENEALOGIA, '/6128473188/1/')[0], 'and keeps the action');
        $this->assertSame(404, $this->get(self::GENEALOGIA, '/6128473187/')[0], 'an id that never existed is still a 404');
    }

    public function testAPostIsNeverRedirected(): void
    {
        // A 301 would turn it into a GET: it is answered where it was sent (403: no CSRF token).
        $this->assertSame(403, $this->get(self::POS, '/C/1/', 'POST', 'sku=CAM-AZ-M')[0]);
    }

    public function testOrdersAreOnlyReachableByTheirCode(): void
    {
        $this->assertSame(404, $this->getComoPropietario(self::POS, '/order/8137204719000/')[0], 'the old /order/ path is gone');
        $this->assertSame(404, $this->getComoPropietario(self::POS, '/0008137204719000/')[0], 'the row id, padded, is not a code');
        $this->assertSame(200, $this->getComoPropietario(self::POS, '/4821937065182734/')[0]);
    }

    public function testHiddenPersonaPagesAreKeptOutOfSearchEngines(): void
    {
        $noindex = '<meta name="robots" content="noindex">';

        $this->assertStringContainsString($noindex, $this->get(self::GENEALOGIA, self::CARLOS)[1], 'alive');
        $this->assertStringContainsString($noindex, $this->get(self::GENEALOGIA, self::MANUEL . '1/')[1], 'private');
        $this->assertStringNotContainsString($noindex, $this->get(self::GENEALOGIA, '/6128473101/')[1]);
        $this->assertStringNotContainsString($noindex, $this->getComoPropietario(self::GENEALOGIA, self::CARLOS)[1], 'not hidden from the owner');
    }

    /** The form answers 404 for what a visitor can't see, and the owner sees those pages: her footer must not lead nowhere. */
    public function testTheOwnerIsNotOfferedTheWithdrawalFormButAVisitorIs(): void
    {
        $enlace = 'Pedir el retiro de esta página';

        $this->assertStringContainsString($enlace, $this->get(self::GENEALOGIA, '/6128473101/')[1], 'a visitor');
        $this->assertStringNotContainsString($enlace, $this->getComoPropietario(self::GENEALOGIA, '/6128473101/')[1], 'the owner');
        $this->assertStringNotContainsString($enlace, $this->getComoPropietario(self::GENEALOGIA, '/412000007/')[1], 'an event a visitor cannot see');
    }
}
