<?php

declare(strict_types=1);

namespace App\Controllers\Archivos;

use App\Support\Rutas\SitemapEstado;

/**
 * /sitemap/{tipo}/{n}.xml: one part of a type, with the URLs it holds.
 *
 * Part of App\Controllers\ArchivosController (its constants and state): it only holds the methods.
 */
trait Partes
{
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
