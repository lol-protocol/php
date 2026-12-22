<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

/** Cabeceras de respuesta: una página oculta responde exactamente como una inexistente, y las funcionales llevan noindex. */
final class ResponseHeadersTest extends PruebaDeCabecerasDeRespuesta
{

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
}
