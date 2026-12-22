<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\ExclusionSolicitud;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Nucleo\Config;
use App\Support\Nucleo\Logger;
use App\Support\Seguridad\RateLimiter;

/**
 * Los dos topes del formulario público de exclusión: los envíos de un visitante por hora y las solicitudes que esperan
 * una decisión en total. Ninguno depende de la persona: por eso pueden contestar 429 sin delatar nada de ella.
 *
 * Es parte de App\Controllers\Genealogy\ExclusionSolicitudController: solo tiene el método (las constantes no pueden
 * ir en un rasgo antes de PHP 8.2).
 */
trait Cupo
{
    /**
     * Null si hay cupo; si no, la respuesta 429 que lo dice.
     *
     * @param int $porHora lo que vale `EXCLUSION_MAX_POR_HORA` si el entorno no lo cambia
     * @param int $pendientes lo que vale `EXCLUSION_MAX_PENDIENTES` si el entorno no lo cambia
     */
    private function sinCupo(ExclusionRepository $repo, int $porHora, int $pendientes): ?string
    {
        $limitador = RateLimiter::getInstance();
        if (!$limitador->isAllowed('exclusion:' . $limitador->getClientIp(), Config::getInt('EXCLUSION_MAX_POR_HORA', $porHora), RateLimiter::VENTANA_MAXIMA)) {
            return $this->demasiados('Enviaste varias solicitudes en esta hora. Prueba más tarde.', $limitador->retryAfter());
        }
        $tope = Config::getInt('EXCLUSION_MAX_PENDIENTES', $pendientes);
        if ($repo->pendientesEnTotal() >= $tope) {
            // Without this line nobody would know the form closed: the people it turns away only see a 429.
            Logger::getInstance()->warning('Formulario de exclusión cerrado: la cola llegó a su tope', ['tope' => $tope]);

            return $this->demasiados('Hay muchas solicitudes por revisar. Prueba más tarde.', 3600);
        }

        return null;
    }
}
