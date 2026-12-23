<?php

declare(strict_types=1);

namespace App\Support\Seguridad\Sesion;

use App\Support\Nucleo\Tiempo;

/** Two methods of Ciclo. isValid() read a mark that start() left at its end:
 *
 *     if (!isset($_SESSION['_session_started'])) {
 *         $_SESSION['_session_started'] = time();
 *     }
 * */
trait RetiradoDeCiclo
{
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
}
