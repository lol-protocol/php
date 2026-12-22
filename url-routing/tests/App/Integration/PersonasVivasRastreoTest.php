<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;

/** Un rastreo de todo el sitio: ninguna página muestra a un visitante nada de las personas vivas ni de las privadas. */
final class PersonasVivasRastreoTest extends PruebaDePersonasOcultas
{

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
