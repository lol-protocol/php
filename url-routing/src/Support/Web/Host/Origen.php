<?php

declare(strict_types=1);

namespace App\Support\Web\Host;

use App\Support\Seguridad\HttpSecurityHeaders;

/**
 * The origin (scheme and host) of the request or of the configured base.
 *
 * Part of App\Support\Web\HostParser (its constants and state): it only holds the methods.
 */
trait Origen
{
    /** This request's scheme://host, for absolute URLs. Only a plain host name is trusted from the Host header. */
    public static function origen(): string
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if (preg_match('/^[a-z0-9.-]+(:\d+)?$/', $host) !== 1) {
            $host = 'localhost';
        }

        return (HttpSecurityHeaders::isHttps() ? 'https' : 'http') . '://' . $host;
    }

    /**
     * The address of this page in the base language: the same host with the language subdomain of this request
     * (eng.) replaced by the base one (spa.); the bare domain and the base language stay as they are. It is the
     * canonical of a page that is not translated: its copy under another language's subdomain is Spanish text, so it
     * is not a page of its own.
     */
    public static function origenEnBase(): string
    {
        [$esquema, $host] = explode('://', self::origen(), 2);
        $parts = explode('.', $host);
        if (count($parts) > 2 && isset(self::idiomas()[$parts[0]])) {
            $parts[0] = self::IDIOMA_BASE;
        }

        return $esquema . '://' . implode('.', $parts);
    }
}
