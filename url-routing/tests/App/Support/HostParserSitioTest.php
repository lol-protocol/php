<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Web\HostParser;
use Tests\Support\PruebaDeHostParser;

/**
 * HostParser: the site of a host, upper case, the trailing dot, IPv6 and what the client writes.
 */
class HostParserSitioTest extends PruebaDeHostParser
{
    public function testSitioIsPosForThePosDomainsAndTheirSubdomainsAndGenealogyForTheRest(): void
    {
        putenv('POS_DOMAINS=tienda.example, otra.test');
        try {
            $this->assertSame('pos', HostParser::sitio('tienda.example'));
            $this->assertSame('pos', HostParser::sitio('eng.tienda.example:8080'), 'a language subdomain and a port');
            $this->assertSame('pos', HostParser::sitio('otra.test'), 'the list is trimmed');
            $this->assertSame('genealogy', HostParser::sitio('conce.com'));
            $this->assertSame('genealogy', HostParser::sitio('notienda.example'), 'a suffix that is not a subdomain');
        } finally {
            putenv('POS_DOMAINS');
        }
        $this->assertSame('pos', HostParser::sitio('contrastocolor.test'), 'the default list');
    }

    public function testElHostNoDistingueMayusculasNiElPuntoFinal(): void
    {
        $this->assertSame('pos.example.com', HostParser::analizar('POS.Example.COM')['host_sin_puerto']);
        $this->assertSame('pos.example.com', HostParser::analizar('pos.example.com.')['host_sin_puerto'], 'FQDN');
        $this->assertSame('pos.example.com', HostParser::analizar(' pos.example.com:8080 ')['host_sin_puerto']);
        $this->assertSame(['pos', 'example', 'com'], HostParser::analizar('POS.example.com.:443')['partes']);
    }

    public function testUnaDireccionIPv6SeCortaEnElCorcheteNoEnLosDosPuntos(): void
    {
        $this->assertSame('[::1]', HostParser::analizar('[::1]:8080')['host_sin_puerto']);
        $this->assertSame('[2001:db8::1]', HostParser::analizar('[2001:DB8::1]')['host_sin_puerto']);
    }

    public function testElSitioYElIdiomaNoDependenDeComoEscribeElHostElCliente(): void
    {
        $this->assertSame('pos', HostParser::sitio('CONTRASTOCOLOR.APP'));
        $this->assertSame('pos', HostParser::sitio('contrastocolor.app.'), 'a fully qualified host name');
        $this->assertSame('genealogy', HostParser::sitio('[::1]:8080'));
        $this->assertSame('eng', HostParser::idiomaDe('ENG.example.com.', ['spa', 'eng']));
        $this->assertSame('spa', HostParser::idiomaDe('example.com.', ['spa', 'eng']), 'the bare domain with a trailing dot');
    }

    public function testUnaComaDeMasEnPosDomainsNoAgregaUnDominioVacio(): void
    {
        $antes = getenv('POS_DOMAINS');
        putenv('POS_DOMAINS=tienda.test,');
        try {
            $this->assertSame('pos', HostParser::sitio('www.tienda.test'));
            $this->assertSame('genealogy', HostParser::sitio(''));
        } finally {
            putenv($antes === false ? 'POS_DOMAINS' : "POS_DOMAINS={$antes}");
        }
    }
}
