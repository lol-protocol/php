<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/** Los errores son una página del sitio sin dirección propia, el 404 dice por qué y no sugiere códigos de pedido. */
final class PagesErroresTest extends PruebaDeSitio
{

    /** @return array<string, array{string, string, int, string}> [host, uri, status, the home link it offers] */
    public static function paginasDeError(): array
    {
        return [
            'genealogía: no existe' => [self::GENEALOGIA, '/999999999/', 404, 'Buscar personas'],
            'POS: no existe' => [self::POS, '/9999999999/', 404, 'Ver el catálogo'],
            'genealogía: la cuenta pide la clave' => [self::GENEALOGIA, '/0/', 401, 'Buscar personas'],
        ];
    }

    /**
     * An error is a page of the site (its header, its search box, a way back) and not a bare title, but it has no
     * address of its own: out of the search engines and with no canonical or hreflang links.
     */
    #[DataProvider('paginasDeError')]
    public function testAnErrorIsAPageOfTheSiteWithNoAddressOfItsOwn(string $host, string $uri, int $estado, string $enlace): void
    {
        [$codigo, $cuerpo] = $this->get($host, $uri, tokenConfigurado: self::TOKEN);

        $this->assertSame($estado, $codigo);
        $this->assertStringContainsString("<h1>{$estado} - ", $cuerpo);
        $this->assertStringContainsString('<header>', $cuerpo, 'the layout of the site');
        $this->assertStringContainsString('Volver al inicio', $cuerpo);
        $this->assertStringContainsString($enlace, $cuerpo);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $cuerpo);
        $this->assertStringNotContainsString('rel="canonical"', $cuerpo);
        $this->assertStringNotContainsString('hreflang', $cuerpo);
    }

    public function testACheckDigitDoesNotTouchAnOrdersRandomCode(): void
    {
        $this->assertSame(200, $this->getComoPropietario(self::POS, '/4821937065182734/')[0]);
        $this->assertSame(
            200,
            $this->get(self::POS, '/4821937065182734/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN), entorno: ['IDS_DIGITO_VERIFICADOR' => 'true'])[0]
        );
    }

    public function testWithACheckDigitAShortIdIsNotOfferedPadded(): void
    {
        [, $con] = $this->get(self::GENEALOGIA, '/47/', entorno: ['IDS_DIGITO_VERIFICADOR' => 'true']);
        [, $sin] = $this->get(self::GENEALOGIA, '/47/');

        $this->assertStringContainsString('Quisiste decir', $sin);
        $this->assertStringNotContainsString('Quisiste decir', $con, 'a padded guess would not be valid either');
    }

    /** @return array<string, array{string, string, string}> host, uri, what the 404 must say */
    public static function pistas(): array
    {
        return [
            'id sin ceros' => [self::GENEALOGIA, '/47/', '<a href="/0000000047/">/0000000047/</a> (persona)'],
            'id demasiado largo' => [self::GENEALOGIA, '/123456789012/', 'Ningún tipo usa 12 dígitos'],
            'accion que no existe' => [self::GENEALOGIA, '/6128473101/9/', 'Sus acciones: 1 ascendencia, 2 descendencia'],
            'tipo sin acciones' => [self::POS, '/7300001/1/', 'solo el id, sin acciones'],
            'idioma en la ruta' => [self::GENEALOGIA, '/eng/', 'el idioma va en el subdominio'],
            'palabra' => [self::POS, '/carrito/', 'no llevan palabras'],
            'lugar demasiado hondo' => [self::GENEALOGIA, '/mx/jal/gdl/x/', 'Un lugar es país'],
        ];
    }

    #[DataProvider('pistas')]
    public function testA404SaysWhyFromTheShapeOfTheUrl(string $host, string $uri, string $pista): void
    {
        [$codigo, $body] = $this->get($host, $uri);

        $this->assertSame(404, $codigo);
        $this->assertStringContainsString($pista, $body);
    }

    public function testA404NeverSuggestsAnOrderCode(): void
    {
        $this->assertStringNotContainsString('(orden)', $this->get(self::POS, '/47/')[1]);
    }
}
