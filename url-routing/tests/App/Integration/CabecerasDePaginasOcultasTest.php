<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeCabeceras;

/**
 * A page that is hidden from a visitor must be indistinguishable from one that does not exist, headers included. The ids are
 * guessable URLs, so any header that only the hidden page sent would tell anyone which private collections and orders exist.
 * These requests go to PHP's built-in web server (the CLI has no real HTTP response: see tests/Support/request.php).
 */
class CabecerasDePaginasOcultasTest extends PruebaDeCabeceras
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
}
