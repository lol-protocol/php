<?php

declare(strict_types=1);

namespace App\Support\Seguridad\Sesion;

use App\Support\Seguridad\AccessPolicy;
use App\Support\Seguridad\HttpSecurityHeaders;

/**
 * Starting and renewing the session.
 *
 * Part of App\Support\Seguridad\SessionManager (its constants and state): it only holds the methods.
 */
trait Ciclo
{
    public function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                // PHP would add its own Cache-Control, Expires and Pragma here, and only on requests that
                // start a session. Every response gets them from HttpSecurityHeaders instead, so a page
                // does not become cacheable just because its visitor has no cookie.
                'cache_limiter' => '',
                'cookie_httponly' => true,
                'cookie_secure' => $this->isSecure(),
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true,
                // PHP's garbage collector (where it runs: Debian and Ubuntu turn it off and clean with a cron
                // job that reads php.ini instead, see docs/ACCESO.md) must not delete the session of an owner
                // who has been idle for less than AccessPolicy::INACTIVIDAD_MAXIMA. The default is 24 minutes.
                'gc_maxlifetime' => AccessPolicy::INACTIVIDAD_MAXIMA,
            ]);
        }
    }

    public function regenerateId(): void
    {
        session_regenerate_id(true);
    }

    private function isSecure(): bool
    {
        return HttpSecurityHeaders::isHttps();
    }
}
