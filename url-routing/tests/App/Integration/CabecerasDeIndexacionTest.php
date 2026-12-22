<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeCabeceras;

/**
 * Which pages carry X-Robots-Tag: noindex. Requests go to PHP's built-in web server (see tests/Support/request.php).
 */
class CabecerasDeIndexacionTest extends PruebaDeCabeceras
{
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

    /** A GEDCOM file is for whoever asked for it; a hidden collection's export must still look like a missing one (above). */
    public function testTheGedcomExportCarriesNoindex(): void
    {
        $respuesta = $this->pedirAlServidor(self::GENEALOGIA, '/1048293/3/', ['Authorization' => 'Basic ' . base64_encode('propietario:' . self::TOKEN)]);

        $this->assertSame(200, $respuesta['status']);
        $this->assertSame(['noindex'], $respuesta['headers']['x-robots-tag']);
    }
}
