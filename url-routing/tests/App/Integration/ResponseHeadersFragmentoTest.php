<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeCabeceras;

/**
 * The page and the fragment of a listing (X-Fragmento) on the built-in server; see CabecerasDePaginasOcultasTest for why these need real HTTP.
 */
class ResponseHeadersFragmentoTest extends PruebaDeCabeceras
{
    /**
     * The same URL, two answers: the page, or, with `X-Fragmento: 1`, only the list and its navigation (what the script
     * at /b.js appends). No second URL shape, and a request without the header (a crawler, a browser without JavaScript)
     * never gets a fragment.
     */
    public function testAListingAnswersThePageOrOnlyItsFragmentOnTheSameUrl(): void
    {
        $pagina = $this->pedirAlServidor(self::GENEALOGIA, '/b/6/zeta/2/');
        $fragmento = $this->pedirAlServidor(self::GENEALOGIA, '/b/6/zeta/2/', ['X-Fragmento' => '1']);

        $this->assertSame(200, $pagina['status']);
        $this->assertSame(200, $fragmento['status']);
        $this->assertStringContainsString('<html', $pagina['body']);
        $this->assertStringContainsString('<h1>Apellidos</h1>', $pagina['body']);
        $this->assertStringContainsString('<script src="/b.js"></script>', $pagina['body']);

        $this->assertStringNotContainsString('<html', $fragmento['body']);
        $this->assertStringNotContainsString('<h1>', $fragmento['body'], 'no page around it');
        $this->assertStringNotContainsString('<script', $fragmento['body']);
        $this->assertStringContainsString('<ul class="lista">', $fragmento['body']);
        $this->assertStringContainsString('href="/600051/"', $fragmento['body'], 'the first row of page 2');
        $this->assertStringContainsString('href="/600100/"', $fragmento['body']);
        $this->assertStringNotContainsString('href="/600050/"', $fragmento['body'], 'only page 2');
        $this->assertStringContainsString('rel="next"', $fragmento['body'], 'the fragment says where the next page is');
        $this->assertStringContainsString('href="/b/6/zeta/3/"', $fragmento['body']);
        $this->assertStringContainsString('rel="prev"', $fragmento['body']);
    }

    public function testTheFragmentOfTheLastPageHasNoNextLink(): void
    {
        $fragmento = $this->pedirAlServidor(self::GENEALOGIA, '/b/6/zeta/3/', ['X-Fragmento' => '1']);

        $this->assertStringContainsString('href="/600130/"', $fragmento['body']);
        $this->assertStringNotContainsString('rel="next"', $fragmento['body']);
    }

    /** Only the exact value 1 asks for a fragment: anything else is the page. */
    public function testOnlyTheExactHeaderValueAsksForAFragment(): void
    {
        foreach (['0', 'true', '11'] as $valor) {
            $this->assertStringContainsString('<html', $this->pedirAlServidor(self::GENEALOGIA, '/b/6/zeta/', ['X-Fragmento' => $valor])['body'], "X-Fragmento: {$valor}");
        }
    }

    /** The same URL varies with a request header: a cache has to be told. */
    public function testAListingVariesOnTheFragmentHeader(): void
    {
        foreach ([[], ['X-Fragmento' => '1']] as $cabeceras) {
            $this->assertContains('X-Fragmento', $this->pedirAlServidor(self::GENEALOGIA, '/b/6/zeta/', $cabeceras)['headers']['vary'] ?? [], json_encode($cabeceras) ?: '');
        }
    }

    public function testThePosListingHasTheFragmentToo(): void
    {
        $pagina = $this->pedirAlServidor(self::POS, '/b/8/');
        $fragmento = $this->pedirAlServidor(self::POS, '/b/8/', ['X-Fragmento' => '1']);

        $this->assertStringContainsString('<html', $pagina['body']);
        $this->assertStringNotContainsString('<html', $fragmento['body']);
        $this->assertStringContainsString('<ul class="lista">', $fragmento['body']);
    }
}
