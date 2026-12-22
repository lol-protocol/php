<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeEnlaces;

/**
 * Real requests to the built-in server: every link a page writes is canonical and leads to a page that exists.
 */
class EnlacesTest extends PruebaDeEnlaces
{
    public function testGenealogyLinksAreAllCanonicalAndAllExist(): void
    {
        [$paginas, $mal] = $this->recorrer(self::GENEALOGIA, $this->semillas(self::GENEALOGIA, ['/b/10/', '/b/9/', '/b/8/', '/b/7/', '/b/6/', '/b/5/'], false), false);

        $this->assertSame([], $mal, "Enlaces que redirigen o no existen:\n" . implode("\n", $mal));
        $this->assertGreaterThan(40, count($paginas), 'the crawl found almost nothing: is it following links?');
        foreach (['#10', '#9', '#8', '#7', '#6', '#5', 'mx', 'b'] as $tipo) {
            $this->assertContains($tipo, self::tipos($paginas), "the crawl never reached a page of type {$tipo}");
        }
    }

    public function testPosLinksAreAllCanonicalAndAllExist(): void
    {
        [$paginas, $mal] = $this->recorrer(self::POS, $this->semillas(self::POS, ['/b/8/', '/b/7/', '/b/6/', '/b/5/', '/b/4/', '/c/'], false), false);

        $this->assertSame([], $mal, "Enlaces que redirigen o no existen:\n" . implode("\n", $mal));
        $this->assertGreaterThan(15, count($paginas));
        foreach (['#8', '#7', '#6', '#5', '#4', 'b'] as $tipo) {
            $this->assertContains($tipo, self::tipos($paginas), "the crawl never reached a page of type {$tipo}");
        }
    }

    /** The owner sees more (edit, privacy, the account): her links must be as good as a visitor's. */
    public function testTheOwnersLinksAreAllCanonicalAndAllExist(): void
    {
        [$paginas, $mal] = $this->recorrer(self::GENEALOGIA, $this->semillas(self::GENEALOGIA, ['/0/', '/b/10/', '/b/7/'], true), true);
        [$paginasPos, $malPos] = $this->recorrer(self::POS, $this->semillas(self::POS, ['/0/', '/b/8/'], true), true);

        $this->assertSame([], array_merge($mal, $malPos), "Enlaces que redirigen o no existen:\n" . implode("\n", array_merge($mal, $malPos)));
        $this->assertContains('0', self::tipos($paginas), 'the owner reached the account');
        $this->assertContains('0', self::tipos($paginasPos));
    }
}
