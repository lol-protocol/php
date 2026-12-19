<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use Tests\Support\PruebaDeSitio;

/**
 * Lo que un visitante no debe ver: personas que pueden estar vivas, el formulario del propietario para decir quién vive y personas de colecciones privadas.
 * Extremo a extremo, como PagesTest: ver PruebaDeSitio.
 */
class PersonasVivasYPrivadasTest extends PruebaDeSitio
{
    /** What must not reach a visitor: every way the demo has of saying who Carlos and Lucía are. */
    private const DATOS_DE_VIVAS = ['Carlos', 'Lucía', 'García Martínez', '22 mar 1952', '9 ago 1955', '1952–', '1955–'];

    public function testALivingPersonaPageNamesNobodyAndListsNothing(): void
    {
        foreach (['', '1/', '2/', '3/', '4/'] as $accion) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, self::CARLOS . $accion);

            $this->assertSame(200, $codigo, "persona {$accion}");
            $this->assertStringContainsString('Persona viva', $body);
            $this->assertStringContainsString('podrían estar vivas', $body);
            foreach (self::DATOS_DE_VIVAS as $dato) {
                $this->assertStringNotContainsString($dato, $body, "{$dato} on persona {$accion}");
            }
            // Nor who his parents are: that would say who he is.
            $this->assertStringNotContainsString('Antonio', $body);
            $this->assertStringNotContainsString('Guadalajara', $body);
        }
    }

    public function testADeceasedPersonaStillShowsEverythingButItsLivingRelatives(): void
    {
        [, $body] = $this->get(self::GENEALOGIA, '/6128473101/2/');

        $this->assertStringContainsString('Antonio García Fernández', $body);
        $this->assertStringContainsString('Persona viva', $body, 'living descendants stay in the tree, unnamed');
        foreach (self::DATOS_DE_VIVAS as $dato) {
            $this->assertStringNotContainsString($dato, $body, $dato);
        }

        [, $ficha] = $this->get(self::GENEALOGIA, '/6128473103/');
        $this->assertStringContainsString('1898', $ficha);
        $this->assertStringContainsString('Oviedo', $ficha);
    }

    public function testTheSearchNeverFindsLivingPeople(): void
    {
        foreach (['carlos', 'lucía', 'garcía martínez', 'persona viva'] as $q) {
            [, $body] = $this->get(self::GENEALOGIA, self::buscar(10, $q));

            $this->assertStringContainsString('Sin resultados', $body, $q);
            $this->assertStringNotContainsString('Persona viva ', $body, $q);
        }

        [, $todos] = $this->get(self::GENEALOGIA, '/b/10/');
        $this->assertStringContainsString('José García Álvarez', $todos);
        $this->assertStringNotContainsString('Carlos', $todos);
    }

    public function testTheGedcomOfAPublicTreeCarriesNothingAboutLivingPeople(): void
    {
        [$codigo, $gedcom] = $this->get(self::GENEALOGIA, '/1048293/3/');

        $this->assertSame(200, $codigo);
        $this->assertSame(9, substr_count($gedcom, ' INDI'), 'the shape of the tree is kept');
        $this->assertStringContainsString('1 NAME José /García Álvarez/', $gedcom);
        foreach (self::DATOS_DE_VIVAS as $dato) {
            $this->assertStringNotContainsString($dato, $gedcom, $dato);
        }
        $this->assertStringContainsString('1 NAME Persona viva', $gedcom);
    }

    /** @return list<string> every URL the demo database can produce, for an exhaustive crawl */
    private function urlsDeLaDemo(): array
    {
        $db = new Database('sqlite:' . self::$dir . '/genealogy.sqlite');
        $ids = static fn(string $sql): array => array_column($db->fetchAll($sql), 'id');
        $urls = ['/'];

        foreach ($ids('SELECT id FROM personas') as $id) {
            array_push($urls, "/{$id}/", "/{$id}/1/", "/{$id}/2/", "/{$id}/3/", "/{$id}/4/");
        }
        foreach ($ids('SELECT id FROM sucesos') as $id) {
            $urls[] = "/{$id}/";
        }
        foreach ($ids('SELECT id FROM registros') as $id) {
            array_push($urls, "/{$id}/", "/{$id}/1/");
        }
        foreach ($ids('SELECT id FROM colecciones') as $id) {
            array_push($urls, "/{$id}/", "/{$id}/1/", "/{$id}/2/", "/{$id}/3/");
        }
        foreach ($ids('SELECT id FROM grupos') as $id) {
            array_push($urls, "/{$id}/", "/{$id}/1/", "/{$id}/2/");
        }
        foreach ($ids('SELECT id FROM organizaciones') as $id) {
            array_push($urls, "/{$id}/", "/{$id}/1/", "/{$id}/2/");
        }
        foreach (array_column($db->fetchAll('SELECT ruta FROM lugares'), 'ruta') as $ruta) {
            array_push($urls, "/{$ruta}/", "/{$ruta}/1/", "/{$ruta}/2/");
        }
        foreach ([10, 9, 8, 7, 6, 5] as $tipo) {
            $urls[] = "/b/{$tipo}/";
            foreach (['carlos', 'lucía', 'garcía', 'nacimiento', 'acta', 'guadalajara', 'manuel', 'cano', 'padrino', 'oviedo'] as $q) {
                $urls[] = self::buscar($tipo, $q);
            }
        }

        return $urls;
    }

    /**
     * The safety net: a visitor crawls every page the demo can produce, one by one, and
     * nothing about Carlos or Lucía may show up anywhere: not in a tree, a list, a place,
     * an event, a record, a surname page, the search, or the GEDCOM. A new page or query
     * that forgets Privacidad fails here.
     */
    public function testNoPageShowsAVisitorAnythingAboutLivingPeople(): void
    {
        $urls = $this->urlsDeLaDemo();
        $this->assertGreaterThan(100, count($urls));

        foreach ($urls as $uri) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, $uri);
            // A redirect's empty body would pass without checking anything: every URL here must be canonical.
            $this->assertNotSame(301, $codigo, $uri);
            foreach (array_merge(self::DATOS_DE_VIVAS, self::DATOS_PRIVADOS) as $dato) {
                $this->assertStringNotContainsString($dato, $body, "«{$dato}» on {$uri}");
            }
        }
    }

    // --- the owner's page to say who lives -----------------------------------------------------------------
    // /{persona}/5/ changes personas.viva in the database the whole class shares, so every test that
    // saves puts the flag back (VIVA_ORIGINAL) before it ends: the crawler and the other pages rely on Carlos
    // being presumed alive.

    private const PRIVACIDAD_CARLOS = '/6128473108/5/';

    private function marcaVivaDeCarlos(): mixed
    {
        $db = new Database('sqlite:' . self::$dir . '/genealogy.sqlite');

        return $db->fetchOne('SELECT viva FROM personas WHERE id = 6128473108')['viva'];
    }

    private function restaurarMarcaDeCarlos(): void
    {
        (new Database('sqlite:' . self::$dir . '/genealogy.sqlite'))->execute('UPDATE personas SET viva = NULL WHERE id = 6128473108');
    }

    /** A new database has no user 1: the owner, who has the right token, must be told so instead of seeing a bare 404. */
    public function testTheOwnersAccountAreaSaysWhenTheFixedUserDoesNotExist(): void
    {
        $vacias = [];
        foreach (['genealogy' => 'DB_DSN_GENEALOGY', 'pos' => 'DB_DSN_POS'] as $sitio => $variable) {
            $archivo = self::$dir . "/vacia-{$sitio}.sqlite";
            @unlink($archivo);
            Migrator::forSite(new Database("sqlite:{$archivo}"), $sitio)->migrate();
            $vacias[$variable] = "sqlite:{$archivo}";
        }

        foreach ([self::GENEALOGIA, self::POS] as $host) {
            [$codigo, $body] = $this->get($host, '/0/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN), entorno: $vacias);

            $this->assertSame(404, $codigo, $host);
            $this->assertStringContainsString('No existe el usuario 1', $body, $host);
            $this->assertStringContainsString('DESPLIEGUE.md', $body, $host);

            // Whoever is not the owner is still asked for the credentials, and learns nothing of the database.
            [$codigo, $body] = $this->get($host, '/0/', tokenConfigurado: self::TOKEN, entorno: $vacias);
            $this->assertSame(401, $codigo, $host);
            $this->assertStringNotContainsString('usuario', $body, $host);
        }
    }

    public function testThePageToMarkWhoLivesIsClosedToVisitors(): void
    {
        $this->assertSame(404, $this->get(self::GENEALOGIA, self::PRIVACIDAD_CARLOS)[0], 'no OWNER_TOKEN: closed to everyone');

        [$codigo, $body] = $this->getConTokenConfigurado(self::GENEALOGIA, self::PRIVACIDAD_CARLOS);
        $this->assertSame(401, $codigo, 'the persona is public, so asking for credentials confirms nothing');
        $this->assertStringNotContainsString('Carlos', $body);

        $this->assertSame(401, $this->getConTokenConfigurado(self::GENEALOGIA, self::PRIVACIDAD_CARLOS, self::basic('otra-clave-cualquiera-0123'))[0]);
    }

    public function testAVisitorsPostCannotChangeTheFlag(): void
    {
        $codigo = $this->get(self::GENEALOGIA, self::PRIVACIDAD_CARLOS, 'POST', 'viva=no', tokenConfigurado: self::TOKEN)[0];

        $this->assertContains($codigo, [401, 403]);
        $this->assertNull($this->marcaVivaDeCarlos());
    }

    public function testTheOwnerSeesTheFormAndTheLinkToIt(): void
    {
        [$codigo, $body] = $this->getComoPropietario(self::GENEALOGIA, self::PRIVACIDAD_CARLOS);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('Carlos García Martínez', $body, 'the owner sees the real name');
        $this->assertStringContainsString('Sin marca: se decide por las fechas', $body);
        $this->assertStringContainsString('Solo «Persona viva»', $body, 'what a visitor gets');
        $this->assertMatchesRegularExpression('/name="csrf_token" value="[0-9a-f]{64}"/', $body);
        foreach (['si', 'no', 'deducir'] as $valor) {
            $this->assertStringContainsString('name="viva" value="' . $valor . '"', $body);
        }
        $this->assertStringContainsString('name="viva" value="deducir" checked', $body);

        $this->assertStringContainsString('/6128473108/5/', $this->getComoPropietario(self::GENEALOGIA, self::CARLOS)[1], 'the persona page links to it');
        $this->assertStringNotContainsString('/6128473108/5/', $this->get(self::GENEALOGIA, self::CARLOS)[1], 'a visitor is not shown the link');
    }

    /** For a visitor /{id}/2/ answers 401, so the tab that leads there is only shown to the owner. */
    public function testOnlyTheOwnerIsOfferedTheEditTabOfACollection(): void
    {
        foreach (['/1048293/', '/1048293/1/'] as $uri) {
            [$codigo, $visitante] = $this->get(self::GENEALOGIA, $uri);
            $this->assertSame(200, $codigo, $uri);
            $this->assertStringContainsString('/1048293/1/', $visitante, "{$uri}: the tree tab is there for everyone");
            $this->assertStringNotContainsString('/1048293/2/', $visitante, "{$uri}: a visitor is not offered a page that refuses them");

            $this->assertStringContainsString('/1048293/2/', $this->getComoPropietario(self::GENEALOGIA, $uri)[1], "{$uri}: the owner is");
        }
    }

    public function testTheOwnerCanMarkAPersonaAsDeceasedAndBackToDeduced(): void
    {
        try {
            $conectar = fn(string $metodo, string $cuerpo, ?string $sid) => $this->get(
                self::GENEALOGIA, self::PRIVACIDAD_CARLOS, $metodo, $cuerpo, $sid, self::TOKEN, self::basic(self::TOKEN)
            );
            [, $pagina, $sid] = $conectar('GET', '', null);
            preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $pagina, $m);
            $token = $m[1];

            // Falleció: the visitor now sees the whole ficha.
            $this->assertSame(303, $conectar('POST', http_build_query(['csrf_token' => $token, 'viva' => 'no']), $sid)[0]);
            $this->assertEquals(0, $this->marcaVivaDeCarlos());
            $this->assertNotNull($this->marcaVivaDeCarlos());
            [$codigo, $visto] = $this->get(self::GENEALOGIA, self::CARLOS);
            $this->assertSame(200, $codigo);
            $this->assertStringContainsString('Carlos', $visto);
            $this->assertStringNotContainsString('podrían estar vivas', $visto);
            $this->assertStringContainsString('Marcada como fallecida', $conectar('GET', '', $sid)[1]);

            // Vive: hidden again, whatever the dates say.
            $this->assertSame(303, $conectar('POST', http_build_query(['csrf_token' => $token, 'viva' => 'si']), $sid)[0]);
            $this->assertEquals(1, $this->marcaVivaDeCarlos());
            $this->assertStringNotContainsString('Carlos', $this->get(self::GENEALOGIA, self::CARLOS)[1]);

            // Deducir: the flag is cleared.
            $this->assertSame(303, $conectar('POST', http_build_query(['csrf_token' => $token, 'viva' => 'deducir']), $sid)[0]);
            $this->assertNull($this->marcaVivaDeCarlos());
        } finally {
            $this->restaurarMarcaDeCarlos();
        }
    }

    public function testSavingNeedsTheCsrfTokenAndAKnownValue(): void
    {
        try {
            $conectar = fn(string $cuerpo, ?string $sid) => $this->get(
                self::GENEALOGIA, self::PRIVACIDAD_CARLOS, 'POST', $cuerpo, $sid, self::TOKEN, self::basic(self::TOKEN)
            );
            [, $pagina, $sid] = $this->getConSesionDePropietario(self::PRIVACIDAD_CARLOS);
            preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $pagina, $m);

            $this->assertSame(403, $conectar('viva=no', $sid)[0], 'no token');
            $this->assertSame(403, $conectar('csrf_token=incorrecto&viva=no', $sid)[0], 'wrong token');
            $this->assertSame(403, $conectar('csrf_token[]=x&viva=no', $sid)[0], 'token sent as an array');
            $this->assertSame(400, $conectar(http_build_query(['csrf_token' => $m[1], 'viva' => 'quizas']), $sid)[0], 'unknown value');
            $this->assertSame(400, $conectar(http_build_query(['csrf_token' => $m[1]]), $sid)[0], 'no value');
            $this->assertSame(400, $conectar('csrf_token=' . $m[1] . '&viva[]=no', $sid)[0], 'value sent as an array');
            $this->assertNull($this->marcaVivaDeCarlos(), 'none of them changed anything');
        } finally {
            $this->restaurarMarcaDeCarlos();
        }
    }

    public function testThePageToMarkWhoLivesAnswers404ForAPersonaThatDoesNotExist(): void
    {
        $this->assertSame(404, $this->getComoPropietario(self::GENEALOGIA, '/6128479999/5/')[0]);
    }

    /** @return array{int, string, string} [status, body, session id] of an owner's GET that starts a session. */
    private function getConSesionDePropietario(string $uri): array
    {
        return $this->get(self::GENEALOGIA, $uri, tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN));
    }

    // --- people who are only in private collections ------------------------------------------------------
    // Manuel Ruiz Cano (1870-1944) is dead, and is only in the private collection "Borrador de Luis".

    /** What must not reach a visitor: every way the demo has of saying who Manuel is, or of what he took part in. */
    private const DATOS_PRIVADOS = [
        'Manuel', 'Ruiz Cano', '4 mar 1870', '19 ago 1944', '20 ago 1944', '10 may 1921',
        'despedir a su padrino', 'Acta de defunción de Manuel',
    ];

    public function testAPrivatePersonaPageNamesNobodyAndListsNothing(): void
    {
        foreach (['', '1/', '2/', '3/', '4/'] as $accion) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, self::MANUEL . $accion);

            $this->assertSame(200, $codigo, "persona {$accion}");
            $this->assertStringContainsString('Persona privada', $body);
            $this->assertStringContainsString('colecciones privadas', $body);
            $this->assertStringNotContainsString('Persona viva', $body, 'he is not alive: the page must not say so');
            foreach (self::DATOS_PRIVADOS as $dato) {
                $this->assertStringNotContainsString($dato, $body, "{$dato} on persona {$accion}");
            }
            $this->assertStringNotContainsString('Oviedo', $body);
        }
    }

    public function testTheEventsAndTheRecordOfAPrivatePersonaAreNotFoundByAVisitor(): void
    {
        foreach (['/412000014/', '/412000015/', '/412000016/', '/81372004/', '/81372004/1/'] as $uri) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, $uri);

            $this->assertSame(404, $codigo, $uri);
            $this->assertSame($this->get(self::GENEALOGIA, '/99999999/')[1], $body, "{$uri} must look like a page that does not exist");
        }
    }

    public function testASearchNeverFindsAPrivatePersona(): void
    {
        foreach (['manuel', 'cano', 'persona privada'] as $q) {
            [, $body] = $this->get(self::GENEALOGIA, self::buscar(10, $q));

            $this->assertStringNotContainsString('Manuel', $body, $q);
            $this->assertStringNotContainsString('Persona privada', $body, $q);
        }
    }

    /** His godson's page keeps the link, unnamed: the tree keeps its shape and says nothing about him. */
    public function testAVisiblePersonasPageShowsHimAsAPrivatePersonaOrNotAtAll(): void
    {
        foreach (['', '3/', '4/'] as $accion) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, '/6128473103/' . $accion);

            $this->assertSame(200, $codigo);
            foreach (self::DATOS_PRIVADOS as $dato) {
                $this->assertStringNotContainsString($dato, $body, "{$dato} on Antonio {$accion}");
            }
        }
    }

    public function testTheOwnerSeesAPrivatePersonaWhole(): void
    {
        [$codigo, $body] = $this->getComoPropietario(self::GENEALOGIA, self::MANUEL);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('Manuel', $body);
        $this->assertStringContainsString('Ruiz Cano', $body);
        $this->assertStringNotContainsString('Persona privada', $body);

        [$codigo, $body] = $this->getComoPropietario(self::GENEALOGIA, '/412000015/');
        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('1944', $body);
    }

    /** Guards the crawl above against passing because it saw nothing: the owner's view does show them. */
    public function testTheOwnerCrawlDoesSeeLivingPeople(): void
    {
        $vistas = [];
        foreach (['/6128473108/', '/6128473101/2/', '/1048293/1/', '/b/10/carlos/', '/1048293/3/'] as $uri) {
            [, $body] = $this->getComoPropietario(self::GENEALOGIA, $uri);
            $vistas[$uri] = str_contains($body, 'Carlos');
        }

        $this->assertSame(array_fill_keys(array_keys($vistas), true), $vistas);
    }
}
