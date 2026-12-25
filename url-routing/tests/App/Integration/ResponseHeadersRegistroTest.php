<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** Cabeceras de respuesta: una página que nombra personas no se indexa, y un 404 o 301 se cuenta por forma y nunca por ruta. */
final class ResponseHeadersRegistroTest extends PruebaDeCabecerasDeRespuesta
{

    public function testAPageThatNamesPeopleSaysNoindexAndAPlaceDoesNot(): void
    {
        foreach (['/6128473101/', '/582317/', '/mx/jal/1/'] as $uri) {
            $respuesta = $this->pedirAlServidor(self::GENEALOGIA, $uri);
            $this->assertSame([200, ['noindex']], [$respuesta['status'], $respuesta['headers']['x-robots-tag'] ?? []], $uri);
        }
        foreach (['/', '/mx/jal/'] as $uri) {
            $this->assertArrayNotHasKey('x-robots-tag', $this->pedirAlServidor(self::GENEALOGIA, $uri)['headers'], $uri);
        }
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
