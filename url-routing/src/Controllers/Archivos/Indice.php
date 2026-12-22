<?php

declare(strict_types=1);

namespace App\Controllers\Archivos;

use App\Repositories\SitemapRepository;
use App\Support\Nucleo\Tiempo;
use App\Support\Rutas\SitemapEstado;

/**
 * /sitemap.xml: the index, with a <lastmod> for each part.
 *
 * Part of App\Controllers\ArchivosController (its constants and state): it only holds the methods.
 */
trait Indice
{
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
                $partes[] = [$url, $desde === null ? null : Tiempo::utcIso($desde)];
            }
        }

        return self::servir($estado, "{$base}/sitemap.xml", self::xml('sitemapindex', 'sitemap', $partes));
    }
}
