<?php

declare(strict_types=1);

namespace App\Support\Seguridad\Sesion;

use App\Support\Nucleo\Tiempo;
use App\Support\Seguridad\AccessPolicy;
use App\Support\Seguridad\HttpSecurityHeaders;

/**
 * Starting, validating, renewing and destroying the session.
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

        // When this session started. The id is regenerated on login by AccessPolicy::recordar(), not here;
        // only isValid(), which nothing calls, reads this mark.
        if (!isset($_SESSION['_session_started'])) {
            $_SESSION['_session_started'] = time();
        }
    }

    /**
     * @deprecated Sin uso desde que se comprobó (2026-11-07): solo la llama su prueba (SessionManagerTest). El vencimiento
     *             de la sesión del propietario lo decide AccessPolicy::sesionValida() (INACTIVIDAD_MAXIMA y
     *             DURACION_MAXIMA), no este plazo fijo de una hora desde que empezó la sesión. Se conserva
     *             como referencia, no se borra.
     */
    public function isValid(): bool
    {
        // Check session timeout (1 hour default)
        $timeout = Tiempo::HORA;
        if (isset($_SESSION['_session_started'])) {
            if (time() - $_SESSION['_session_started'] > $timeout) {
                $this->destroy();
                return false;
            }
        }

        return true;
    }

    public function regenerateId(): void
    {
        session_regenerate_id(true);
    }

    /**
     * @deprecated Sin uso desde que se comprobó (2026-11-07): solo la llama isValid(), que tampoco se usa. Se
     *             conserva como referencia, no se borra.
     */
    public function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name() ?: 'PHPSESSID',
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    private function isSecure(): bool
    {
        return HttpSecurityHeaders::isHttps();
    }
}
