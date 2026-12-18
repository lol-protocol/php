<?php

declare(strict_types=1);

namespace App\Controllers\Archivos;

use App\Support\Web\RespuestaCondicional;
use App\Support\Rutas\SitemapEstado;

/**
 * Building and serving the XML of the sitemap.
 *
 * Part of App\Controllers\ArchivosController (its constants and state): it only holds the methods.
 */
trait Xml
{
    /**
     * Sends $xml, the file at $url, with its validators; a 304 with no body if the client has it already.
     * no-cache: a copy may be kept, but is asked about every time, so a page that left the list is not
     * listed by anyone's cache either.
     */
    private static function servir(SitemapEstado $estado, string $url, string $xml): string
    {
        $etag = '"' . substr(hash('sha256', $xml), 0, 32) . '"';
        $desde = $estado->registrar($url, $xml);

        header('Content-Type: application/xml; charset=UTF-8');
        header('Cache-Control: no-cache');
        header("ETag: {$etag}");
        if ($desde !== null) {
            header('Last-Modified: ' . RespuestaCondicional::fechaHttp($desde));
        }

        if (RespuestaCondicional::sinCambios($_SERVER['HTTP_IF_NONE_MATCH'] ?? null, $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? null, $etag, $desde)) {
            http_response_code(304);
            return '';
        }

        return $xml;
    }

    /** @param list<array{string, string|null}> $entradas each file or page: its URL and, if known, its <lastmod> (already formatted) */
    private static function xml(string $raiz, string $elemento, array $entradas): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . "<{$raiz} xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($entradas as [$url, $lastmod]) {
            $fecha = $lastmod === null ? '' : "<lastmod>{$lastmod}</lastmod>";
            $xml .= "  <{$elemento}><loc>" . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>{$fecha}</{$elemento}>\n";
        }

        return $xml . "</{$raiz}>\n";
    }
}
