<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeCabeceras;

/**
 * The headers of a response, which the page tests (PagesTest and its siblings) cannot see: the CLI has no real
 * HTTP response, so header() does nothing there (see tests/Support/request.php).
 * These requests go to PHP's built-in web server instead.
 *
 * What it guards: a page that is hidden from a visitor must be
 * indistinguishable from one that does not exist, headers included. The ids are
 * guessable URLs, so any header that only the hidden page sent would tell
 * anyone which private collections and orders exist.
 */
class ResponseHeadersTest extends PruebaDeCabeceras
{
    /**
     * Everything about a response that one request may share with another: status,
     * body and headers, without the ones that change on every request.
     *
     * @param array{status: int, headers: array<string, list<string>>, body: string} $r
     * @return array{int, string, array<string, list<string>>}
     */
    private static function huella(array $r): array
    {
        $cabeceras = array_diff_key($r['headers'], array_flip(self::VARIABLES));
        ksort($cabeceras);

        return [$r['status'], $r['body'], $cabeceras];
    }

    /** @return array<string, array{string, string, string}> [host, hidden uri, missing uri of the same kind] */
    public static function paginasOcultas(): array
    {
        return [
            'coleccion privada' => [self::GENEALOGIA, '/1048294/', '/1048200/'],
            'coleccion privada, arbol' => [self::GENEALOGIA, '/1048294/1/', '/1048200/1/'],
            'coleccion privada, editar' => [self::GENEALOGIA, '/1048294/2/', '/1048200/2/'],
            'coleccion privada, GEDCOM' => [self::GENEALOGIA, '/1048294/3/', '/1048200/3/'],
            'pedido de otra persona' => [self::POS, '/7305918264731590/', '/4821937065189999/'],
            'pedido, factura' => [self::POS, '/4821937065182734/1/', '/4821937065189999/1/'],
            'coleccion privada, en inglés' => ['eng.' . self::GENEALOGIA, '/1048294/', '/1048200/'],
            'pedido de otra persona, en inglés' => ['eng.' . self::POS, '/7305918264731590/', '/4821937065189999/'],
        ];
    }

    #[DataProvider('paginasOcultas')]
    public function testAHiddenPageAnswersExactlyLikeAMissingOne(string $host, string $oculta, string $inexistente): void
    {
        $ocultaR = $this->pedirAlServidor($host, $oculta);
        $faltaR = $this->pedirAlServidor($host, $inexistente);

        // The comparison below is only worth something if headers are being observed at all.
        $this->assertSame(404, $faltaR['status']);
        $this->assertArrayHasKey('cache-control', $faltaR['headers'], 'The test server sent no Cache-Control: headers are not being observed');
        $this->assertArrayHasKey('x-content-type-options', $faltaR['headers']);

        $this->assertSame(self::huella($faltaR), self::huella($ocultaR), "{$oculta} must look exactly like {$inexistente}");
    }

    /**
     * robots.txt only keeps crawlers from walking these paths; the header keeps a URL that someone links to
     * out of the results. The pages meant to be found (home, a persona, a producto) must not carry it.
     *
     * @return array<string, array{string, string, bool}> [host, uri, carries X-Robots-Tag: noindex]
     */
    public static function noindex(): array
    {
        return [
            'genealogía: búsqueda' => [self::GENEALOGIA, '/b/10/', true],
            'genealogía: la cuenta, aunque pida la clave' => [self::GENEALOGIA, '/0/', true],
            'genealogía: pedir un retiro' => [self::GENEALOGIA, '/r/582317/', true],
            'genealogía: pedir los datos de una persona' => [self::GENEALOGIA, '/s/6128473101/', true],
            'genealogía: inicio' => [self::GENEALOGIA, '/', false],
            'genealogía: una persona' => [self::GENEALOGIA, '/6128473101/', false],
            'genealogía: un lugar' => [self::GENEALOGIA, '/mx/jal/', false],
            'POS: carrito' => [self::POS, '/c/', true],
            'POS: pago' => [self::POS, '/p/', true],
            'POS: búsqueda' => [self::POS, '/b/8/', true],
            'POS: un producto' => [self::POS, '/81372047/', false],
        ];
    }

    #[DataProvider('noindex')]
    public function testFunctionalPagesCarryNoindex(string $host, string $uri, bool $lleva): void
    {
        $respuesta = $this->pedirAlServidor($host, $uri);

        $this->assertArrayHasKey('x-content-type-options', $respuesta['headers'], 'headers are not being observed');
        $this->assertSame($lleva ? ['noindex'] : null, $respuesta['headers']['x-robots-tag'] ?? null, $uri);
    }

    /**
     * The page of a delivery with a key has the token in its URL, so the browser must not hand that URL to any other
     * site as the Referer, and nothing may store it. It is sent in place of the site's own policy, not next to it.
     */
    public function testALiveDeliveryNeverSaysWhereItWasLinkedFrom(): void
    {
        $r = $this->pedirAlServidor(self::GENEALOGIA, '/e/' . self::$entregas['vigente'] . '/');

        $this->assertSame(200, $r['status']);
        $this->assertArrayHasKey('x-content-type-options', $r['headers'], 'headers are not being observed');
        $this->assertSame(['no-referrer'], $r['headers']['referrer-policy'] ?? null, 'one Referrer-Policy, and it is no-referrer');
        $this->assertSame(['noindex'], $r['headers']['x-robots-tag'] ?? null);
        $this->assertStringContainsString('no-store', implode(',', $r['headers']['cache-control'] ?? []));
        $this->assertStringNotContainsString('<a href="http', $r['body'], 'and no link leaves the page');
    }

    /**
     * An expired or revoked delivery must look exactly like a link nobody ever made, headers included: if only the dead
     * one sent a header of its own, anyone with a token could tell it once existed.
     *
     * @return array<string, array{string}>
     */
    public static function entregasMuertas(): array
    {
        return ['vencida' => ['vencida'], 'revocada' => ['revocada']];
    }

    #[DataProvider('entregasMuertas')]
    public function testADeadDeliveryAnswersExactlyLikeALinkMadeUp(string $cual): void
    {
        $muerta = $this->pedirAlServidor(self::GENEALOGIA, '/e/' . self::$entregas[$cual] . '/');
        $inventada = $this->pedirAlServidor(self::GENEALOGIA, '/e/' . str_repeat('c', 64) . '/');

        $this->assertSame(404, $inventada['status']);
        $this->assertArrayHasKey('x-content-type-options', $inventada['headers'], 'headers are not being observed');
        $this->assertSame(self::huella($inventada), self::huella($muerta), "a {$cual} delivery must look like one made up");
    }

    /** A GEDCOM file is for whoever asked for it; a hidden collection's export must still look like a missing one (above). */
    public function testTheGedcomExportCarriesNoindex(): void
    {
        $respuesta = $this->pedirAlServidor(self::GENEALOGIA, '/1048293/3/', ['Authorization' => 'Basic ' . base64_encode('propietario:' . self::TOKEN)]);

        $this->assertSame(200, $respuesta['status']);
        $this->assertSame(['noindex'], $respuesta['headers']['x-robots-tag']);
    }

    /** @return array<string, array{string, string}> the merged-away grupo's URL => where it moved to */
    public static function grupoFusionado(): array
    {
        return [
            'la página' => ['/582399/', '/582317/'],
            'la red' => ['/582399/1/', '/582317/1/'],
            'la dispersión' => ['/582399/2/', '/582317/2/'],
        ];
    }

    #[DataProvider('grupoFusionado')]
    public function testAMergedGroupRedirectsToTheOneThatStayed(string $vieja, string $nueva): void
    {
        $respuesta = $this->pedirAlServidor(self::GENEALOGIA, $vieja);

        $this->assertSame(301, $respuesta['status']);
        $this->assertSame([$nueva], $respuesta['headers']['location']);
    }

    public function testASitemapGivesAPageItsDayOnlyWhenItsRowHasOne(): void
    {
        $respuesta = $this->pedirAlServidor(self::GENEALOGIA, '/sitemap/10/1.xml');

        $this->assertSame(200, $respuesta['status']);
        $this->assertStringContainsString('<loc>http://tudominio.local/6128473101/</loc><lastmod>2026-03-04</lastmod>', $respuesta['body']);
        $this->assertStringContainsString('<loc>http://tudominio.local/6128473104/</loc></url>', $respuesta['body'], 'a row without a date says nothing');
    }

    /**
     * Every 404 and 301 is counted by the shape of its URL. The server writes the file as the request ends, so the
     * test asks again (briefly) until the line is there.
     *
     * @return list<string> the lines of today's file
     */
    private function lineasDeUrls(): array
    {
        $archivo = self::$dir . '/urls/urls-' . gmdate('Y-m-d') . '.tsv';
        for ($intento = 0; $intento < 20; $intento++) {
            clearstatcache();
            if (is_file($archivo)) {
                return file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            }
            usleep(50_000);
        }

        return [];
    }

    public function testA404AndA301AreCountedByShapeAndNeverByPath(): void
    {
        $this->pedirAlServidor(self::GENEALOGIA, '/6128473777/');                    // a persona that does not exist
        $this->pedirAlServidor(self::GENEALOGIA, '/maria-del-carmen-garcia/');       // a name typed into a URL
        $this->pedirAlServidor(self::GENEALOGIA, '/6128473105');                     // not canonical: 301
        $this->pedirAlServidor(self::GENEALOGIA, '/582399/1/');                      // a merged grupo: 301 to the one that stays
        $this->pedirAlServidor(self::POS, '/cart/');                                 // an old URL: 301 to /c/
        $this->pedirAlServidor(self::GENEALOGIA, '/wp-login.php');
        $this->pedirAlServidor(self::GENEALOGIA, '/6128473101/');                    // 200: not counted

        $lineas = $this->lineasDeUrls();
        $todo = implode("\n", $lineas);

        $this->assertContains("404\t/#10/\t-", $lineas);
        $this->assertContains("404\t/?/\t-", $lineas, 'a name with hyphens is a «?»');
        $this->assertContains("301\t/#10\t/#10/", $lineas);
        $this->assertContains("301\t/#6/#1/\t/#6/#1/", $lineas);
        $this->assertContains("301\t/cart/\t/c/", $lineas, 'the old URL is a word the site routes itself');
        $this->assertContains("404\t/*.php\t-", $lineas);
        $this->assertStringNotContainsString('maria', $todo);
        $this->assertStringNotContainsString('6128473', $todo, 'no id survives');
        $this->assertStringNotContainsString('garcia', $todo);
    }
}
