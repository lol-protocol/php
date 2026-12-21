<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeSitio;

/**
 * robots.txt y los sitemaps: qué lista cada uno, qué fecha lleva y cuándo responde 304.
 * Extremo a extremo, como PagesTest: ver PruebaDeSitio.
 */
class SitemapsTest extends PruebaDeSitio
{
    public function testRobotsKeepsCrawlersOutOfTheAccountAndPointsAtTheSitemap(): void
    {
        [$codigo, $robots] = $this->get(self::GENEALOGIA, '/robots.txt');

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('Disallow: /0/', $robots);
        $this->assertStringContainsString('Sitemap: http://tudominio.local/sitemap.xml', $robots);
        $this->assertStringContainsString('Disallow: /b/', $robots, 'search results');
        $this->assertStringContainsString("Disallow: /x/\n", $robots, 'el panel de exclusiones');

        [, $pos] = $this->get(self::POS, '/robots.txt');
        foreach (['/0/', '/b/', '/c/', '/p/'] as $ruta) {
            $this->assertStringContainsString("Disallow: {$ruta}\n", $pos);
        }
        $this->assertStringContainsString('Sitemap: http://contrastocolor.local/sitemap.xml', $pos);
    }

    public function testPosSitemapListsTheCatalogOnly(): void
    {
        [, $indice] = $this->get(self::POS, '/sitemap.xml');
        foreach (['8', '7', '6', '5', '4'] as $tipo) {
            $this->assertStringContainsString("<loc>http://contrastocolor.local/sitemap/{$tipo}/1.xml</loc>", $indice);
        }
        $this->assertStringNotContainsString('/sitemap/16/', $indice, 'orders are never listed');

        [$codigo, $productos] = $this->get(self::POS, '/sitemap/8/1.xml');
        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('<loc>http://contrastocolor.local/81372047/</loc>', $productos);
        $this->assertStringNotContainsString('/81372050/', $productos, 'discontinued');
        $this->assertSame(404, $this->get(self::POS, '/sitemap/16/1.xml')[0]);
    }

    public function testSitemapIndexListsAPartPerType(): void
    {
        [$codigo, $indice] = $this->get(self::GENEALOGIA, '/sitemap.xml');

        $this->assertSame(200, $codigo);
        foreach (['10', '9', '8', '7', '6', '5', 'l'] as $tipo) {
            $this->assertStringContainsString("<loc>http://tudominio.local/sitemap/{$tipo}/1.xml</loc>", $indice);
        }
    }

    /** Even for the owner: a sitemap is what a visitor may see, whoever asks for it. */
    public function testSitemapListsOnlyWhatAVisitorMaySee(): void
    {
        [, $personas] = $this->getComoPropietario(self::GENEALOGIA, '/sitemap/10/1.xml');
        $this->assertStringContainsString('<loc>http://tudominio.local/6128473101/</loc>', $personas);
        $this->assertStringNotContainsString(self::CARLOS, $personas, 'alive');
        $this->assertStringNotContainsString(self::MANUEL, $personas, 'only in a private colección');

        [, $colecciones] = $this->getComoPropietario(self::GENEALOGIA, '/sitemap/7/1.xml');
        $this->assertStringContainsString('/1048293/', $colecciones);
        $this->assertStringNotContainsString('/1048294/', $colecciones, 'private');

        [, $lugares] = $this->get(self::GENEALOGIA, '/sitemap/l/1.xml');
        $this->assertStringContainsString('<loc>http://tudominio.local/mx/jal/gdl/</loc>', $lugares);
    }

    public function testSitemapPartsThatDontExistAre404(): void
    {
        foreach (['/sitemap/10/2.xml', '/sitemap/99/1.xml', '/sitemap/10/0.xml', '/sitemap/10/1.txt', '/sitemap/10.xml'] as $uri) {
            $this->assertSame(404, $this->get(self::GENEALOGIA, $uri)[0], $uri);
        }
    }

    public function testTheIndexDatesEachPartOnceItHasBeenServed(): void
    {
        $this->get(self::GENEALOGIA, '/sitemap/7/1.xml');
        [, $indice] = $this->get(self::GENEALOGIA, '/sitemap.xml');

        $this->assertMatchesRegularExpression(
            '#<loc>http://tudominio\.local/sitemap/7/1\.xml</loc><lastmod>\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z</lastmod>#',
            $indice
        );
        [, $colecciones] = $this->get(self::GENEALOGIA, '/sitemap/7/1.xml');
        $this->assertStringNotContainsString('<lastmod>', $colecciones, 'the pages carry no date: the tables keep none');
    }

    /** CLI's $_SERVER holds the environment, so a request header goes in as an HTTP_* variable. */
    public function testAPartTheCrawlerAlreadyHasIsA304WithNoBody(): void
    {
        [$codigo, $parte] = $this->get(self::POS, '/sitemap/8/1.xml');
        $this->assertSame(200, $codigo);
        $etag = '"' . substr(hash('sha256', $parte), 0, 32) . '"';

        $this->assertSame([304, ''], array_slice($this->get(self::POS, '/sitemap/8/1.xml', entorno: ['HTTP_IF_NONE_MATCH' => $etag]), 0, 2));
        $this->assertSame([304, ''], array_slice($this->get(self::POS, '/sitemap/8/1.xml', entorno: ['HTTP_IF_NONE_MATCH' => "W/{$etag}"]), 0, 2));
        $this->assertSame([200, $parte], array_slice($this->get(self::POS, '/sitemap/8/1.xml', entorno: ['HTTP_IF_NONE_MATCH' => '"otra"']), 0, 2));
    }

    public function testAPartUnchangedSinceTheIndexDateIsA304(): void
    {
        $this->get(self::POS, '/sitemap/7/1.xml');
        [, $indice] = $this->get(self::POS, '/sitemap.xml');
        preg_match('#/sitemap/7/1\.xml</loc><lastmod>([^<]+)</lastmod>#', $indice, $m);
        $this->assertNotEmpty($m, $indice);
        $fecha = gmdate('D, d M Y H:i:s', (int)strtotime($m[1])) . ' GMT';

        $this->assertSame(304, $this->get(self::POS, '/sitemap/7/1.xml', entorno: ['HTTP_IF_MODIFIED_SINCE' => $fecha])[0]);
        $this->assertSame(200, $this->get(self::POS, '/sitemap/7/1.xml', entorno: ['HTTP_IF_MODIFIED_SINCE' => 'Mon, 01 Jan 2001 00:00:00 GMT'])[0]);
    }

    public function testAnUnwritableStateFolderStillServesTheSitemaps(): void
    {
        file_put_contents(self::$dir . '/no-es-carpeta', 'x');
        $entorno = ['SITEMAP_ESTADO_DIR' => self::$dir . '/no-es-carpeta/sitemaps'];

        [$codigo, $parte] = $this->get(self::GENEALOGIA, '/sitemap/l/1.xml', entorno: $entorno);
        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('<loc>http://tudominio.local/mx/jal/gdl/</loc>', $parte);
        [, $indice] = $this->get(self::GENEALOGIA, '/sitemap.xml', entorno: $entorno);
        $this->assertStringNotContainsString('<lastmod>', $indice, 'no date rather than a false one');
    }
}
