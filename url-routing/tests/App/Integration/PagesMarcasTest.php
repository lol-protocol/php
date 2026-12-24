<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\Proceso;
use Tests\Support\PruebaDeSitio;

/** Lo que se dice a los buscadores y a otros programas: migas, datos de una persona o un producto, búsqueda, GEDCOM y errores de la base. */
final class PagesMarcasTest extends PruebaDeSitio
{

    /** @return list<array> the page's JSON-LD objects */
    private static function jsonLd(string $body): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $body, $m);
        return array_map(static fn(string $j): array => json_decode($j, true, flags: JSON_THROW_ON_ERROR), $m[1]);
    }

    public function testPlacePagesHaveBreadcrumbs(): void
    {
        [, $body] = $this->get(self::GENEALOGIA, '/mx/jal/gdl/1/');

        $this->assertMatchesRegularExpression('#aria-label="Migas de pan">\s*<a href="/">Inicio</a> › <a href="/mx/">México</a> › <a href="/mx/jal/">Jalisco</a> › <a href="/mx/jal/gdl/">Guadalajara</a> › <span aria-current="page">Personas nacidas aquí</span>#', $body);
        $migas = array_values(array_filter(self::jsonLd($body), static fn(array $o): bool => $o['@type'] === 'BreadcrumbList'))[0];
        $this->assertSame(['Inicio', 'México', 'Jalisco', 'Guadalajara', 'Personas nacidas aquí'], array_column($migas['itemListElement'], 'name'));
        $this->assertSame('http://tudominio.local/mx/jal/', $migas['itemListElement'][2]['item']);
    }

    public function testAVisiblePersonaIsDescribedForSearchEnginesAndAHiddenOneIsNot(): void
    {
        $personas = array_values(array_filter(self::jsonLd($this->get(self::GENEALOGIA, '/6128473101/')[1]), static fn(array $o): bool => $o['@type'] === 'Person'));
        $this->assertSame('José García Álvarez', $personas[0]['name']);
        $this->assertSame('http://tudominio.local/6128473101/', $personas[0]['url']);

        foreach ([self::CARLOS, self::MANUEL] as $oculta) {
            $tipos = array_column(self::jsonLd($this->get(self::GENEALOGIA, $oculta)[1]), '@type');
            $this->assertNotContains('Person', $tipos, $oculta);
        }
    }

    public function testAProductIsDescribedWithItsPriceAndAvailability(): void
    {
        $producto = static fn(string $body): array => array_values(array_filter(self::jsonLd($body), static fn(array $o): bool => $o['@type'] === 'Product'))[0];

        $camiseta = $producto($this->get(self::POS, '/81372047/')[1]);
        $this->assertSame('Camiseta básica', $camiseta['name']);
        $this->assertSame(['@type' => 'Offer', 'price' => '199.00', 'priceCurrency' => 'MXN', 'availability' => 'https://schema.org/InStock'], $camiseta['offers']);
        $this->assertSame('https://schema.org/Discontinued', $producto($this->get(self::POS, '/81372050/')[1])['offers']['availability']);
    }

    public function testOrdersCannotBeListedThroughTheSearch(): void
    {
        $this->assertSame(400, $this->getComoPropietario(self::POS, '/b/16/')[0]);
    }

    public function testSearchTreatsPercentLiterally(): void
    {
        [, $body] = $this->get(self::POS, '/b/8/%25/');

        $this->assertStringContainsString('Sin productos disponibles', $body);
    }

    public function testExportIsValidGedcom(): void
    {
        [$codigo, $gedcom] = $this->getComoPropietario(self::GENEALOGIA, '/1048293/3/');

        $this->assertSame(200, $codigo);
        $this->assertStringStartsWith("0 HEAD\r\n", $gedcom);
        $this->assertStringEndsWith("0 TRLR\r\n", $gedcom);
        $this->assertSame(9, substr_count($gedcom, ' INDI'));
        $this->assertStringContainsString("1 NAME Juan /García Hernández/", $gedcom);
        $this->assertStringContainsString("2 DATE 14 FEB 1925", $gedcom);

        // Every pointer used must be defined in the file.
        preg_match_all('/^\d (?:FAMS|FAMC|HUSB|WIFE|CHIL) (@\w+@)/m', $gedcom, $usados);
        preg_match_all('/^0 (@\w+@) /m', $gedcom, $definidos);
        $this->assertSame([], array_values(array_diff(array_unique($usados[1]), $definidos[1])));
    }

    public function testDatabaseErrorsDoNotLeakDetails(): void
    {
        $roto = self::$dir . '/roto.sqlite';
        file_put_contents($roto, 'this is not a database');

        [, $body, $stderr] = Proceso::correr(
            [PHP_BINARY, dirname(__DIR__, 2) . '/Support/request.php', self::GENEALOGIA, '/6128473105/'],
            ['DB_DSN_GENEALOGY' => "sqlite:{$roto}", 'LOG_FILE' => self::$dir . '/app.log']
        );

        $this->assertStringEndsWith('STATUS:500', $stderr);
        $this->assertStringContainsString('Error interno del servidor', $body);
        $this->assertStringNotContainsString('SQLSTATE', $body);
        $this->assertStringNotContainsString($roto, $body);
    }

    public function testEachVariantOfAProductSaysItsColorAndSizeAndLeadsToTheProductsThatHaveThem(): void
    {
        foreach (['/81372048/', '/81372048/1/'] as $pagina) {
            [, $body] = $this->get(self::POS, $pagina);

            $this->assertMatchesRegularExpression('#Rojo / M\s*<div class="meta">Color: <span class="muestra" style="background: \#C62828"></span> <a href="/48215/1/">Rojo</a> · Talla: <a href="/48301/1/">M</a></div>#', $body, $pagina);
        }
        $this->assertStringContainsString('<a href="/81372048/">', $this->get(self::POS, '/48301/1/')[1], 'the link leads to a list with this product');
    }
}
