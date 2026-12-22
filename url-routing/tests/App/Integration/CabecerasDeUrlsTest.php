<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeCabeceras;

/**
 * Redirects, the sitemap and the count of 404 and 301 by URL shape. Requests go to PHP's built-in web server (see tests/Support/request.php).
 */
class CabecerasDeUrlsTest extends PruebaDeCabeceras
{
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
