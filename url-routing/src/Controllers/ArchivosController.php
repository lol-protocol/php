<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Archivos\Xml;
use App\Repositories\SitemapRepository;
use App\Support\Nucleo\Config;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Rutas\SitemapEstado;
use App\Support\Web\HostParser;
use App\Support\Web\RespuestaCondicional;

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

    /** The page of $clave in sitemap file $tipo, relative to the site's root. */
    protected function enlaceDe(string $tipo, string $clave): string
    {
        $nombre = ServiceLocator::getInstance()->getRouter()->typeForLength((int)$tipo);
        return enlace((string)$nombre, $clave);
    }

    /** Absolute URLs need the site's own address: the configured one, otherwise this request's. */
    private function base(): string
    {
        return rtrim((string)Config::get($this->claveUrl(), ''), '/') ?: HostParser::origen();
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

    /**
     * @param array<string, mixed> $params
     */
    public function indice(array $params = []): string
    {
        $repo = $this->repo();
        $base = $this->base();
        $estado = SitemapEstado::desdeConfig();
        $partes = [];
        foreach ($repo->tipos() as $tipo) {
            // The count only decides how many files are announced: a few minutes old is fine, and it is the
            // costly query of the index (every page of the type, behind the privacy filters).
            $cuantas = $estado->cuenta("{$base}/{$tipo}", self::SEGUNDOS_DE_LA_CUENTA, static fn(): int => $repo->cuantas($tipo));
            $total = (int)ceil($cuantas / SitemapRepository::POR_PARTE);
            for ($n = 1; $n <= $total; $n++) {
                $url = "{$base}/sitemap/{$tipo}/{$n}.xml";
                // Known once the part has been served: until then, no date rather than a made-up one.
                $desde = $estado->desde($url);
                $partes[] = [$url, $desde === null ? null : gmdate('Y-m-d\TH:i:s\Z', $desde)];
            }
        }

        return self::servir($estado, "{$base}/sitemap.xml", self::xml('sitemapindex', 'sitemap', $partes));
    }

    /**
     * @param array<string, mixed> $params
     */
    public function parte(array $params = []): string
    {
        $repo = $this->repo();
        $ruta = $params['ruta'] ?? [];
        if (count($ruta) !== 2 || !in_array($ruta[0], $repo->tipos(), true)
            || preg_match('/^([1-9]\d{0,5})\.xml$/', $ruta[1], $m) !== 1) {
            return $this->handleNotFound();
        }

        $entradas = $repo->entradas($ruta[0], (int)$m[1]);
        if ($entradas === []) {
            return $this->handleNotFound();
        }

        $base = $this->base();
        // A page's own <lastmod> is the day its row says its content changed; a row with no date carries none.
        $xml = self::xml('urlset', 'url', array_map(
            fn(array $e): array => [$base . $this->enlaceDe($ruta[0], $e['clave']), $e['fecha']],
            $entradas
        ));

        return self::servir(SitemapEstado::desdeConfig(), "{$base}/sitemap/{$ruta[0]}/{$m[1]}.xml", $xml);
    }
}
