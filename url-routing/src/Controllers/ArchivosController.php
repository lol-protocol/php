<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Archivos\Indice;
use App\Controllers\Archivos\Partes;
use App\Controllers\Archivos\Xml;
use App\Repositories\SitemapRepository;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Web\SitioUrl;

/**
 * /robots.txt, /sitemap.xml (an index) and /sitemap/{tipo}/{n}.xml, where
 * {tipo} is the type's digit width (or the letter its sitemap repository
 * gives a type without one) and {n} the 1-based part: a sitemap file holds
 * at most SitemapRepository::POR_PARTE URLs.
 *
 * Every request asks the database again: a page that is hidden or withdrawn
 * leaves the sitemap at once. What a crawler can skip is the download: each
 * file goes out with an ETag and, when SitemapEstado knows it, a
 * Last-Modified, and a request that already has the current copy gets a 304.
 * The index gives each part the <lastmod> SitemapEstado remembers for it (the
 * last time its list of pages changed). A page carries its own <lastmod> when
 * its row has an `actualizado_en` (genealogy: see migration 010), as a day.
 */
abstract class ArchivosController extends BaseController
{
    use Indice;
    use Partes;
    use Xml;

    /** How long the index keeps the number of pages of a type (see SitemapEstado::cuenta()). */
    private const SEGUNDOS_DE_LA_CUENTA = 300;

    abstract protected function repo(): SitemapRepository;

    /** The .env key with the site's public address (e.g. https://conce.com). */
    abstract protected function claveUrl(): string;

    /**
     * Paths no crawler should walk: the account area, search results, the purchase flow...
     *
     * @return list<string>
     */
    abstract protected function excluidas(): array;

    /**
     * The types the sitemap lists: a type whose pages say `noindex` (config/routes/) is no use to a search engine.
     *
     * @return list<string>
     */
    private function tipos(): array
    {
        $router = ServiceLocator::getInstance()->getRouter();

        return array_values(array_filter($this->repo()->tipos(), static fn(string $tipo): bool => !$router->noindexDeLargo((int)$tipo)));
    }

    /** The page of $clave in sitemap file $tipo, relative to the site's root. */
    protected function enlaceDe(string $tipo, string $clave): string
    {
        $nombre = ServiceLocator::getInstance()->getRouter()->typeForLength((int)$tipo);
        return enlace((string)$nombre, $clave);
    }

    /** Absolute URLs need the site's own address: the configured one, otherwise this request's. */
    private function base(): string
    {
        return SitioUrl::de($this->claveUrl());
    }

    /**
     * @param array<string, mixed> $params
     */
    public function robots(array $params = []): string
    {
        header('Content-Type: text/plain; charset=UTF-8');

        $reglas = array_map(static fn(string $ruta): string => "Disallow: {$ruta}\n", $this->excluidas());
        return "User-agent: *\n" . implode('', $reglas) . "\nSitemap: " . $this->base() . "/sitemap.xml\n";
    }
}
