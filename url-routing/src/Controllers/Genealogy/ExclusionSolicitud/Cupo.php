<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\ExclusionSolicitud;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Nucleo\Config;
use App\Support\Nucleo\Logger;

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
     * @param int $maxPorHora lo que vale `EXCLUSION_MAX_POR_HORA` si el entorno no lo cambia
     * @param int $maxPendientes lo que vale `EXCLUSION_MAX_PENDIENTES` si el entorno no lo cambia
     */
    private function sinCupo(ExclusionRepository $repo, int $maxPorHora, int $maxPendientes): ?string
    {
        $sinCupo = $this->sinCupoPorHora('exclusion', 'EXCLUSION_MAX_POR_HORA', $maxPorHora, 'Enviaste varias solicitudes en esta hora. Prueba más tarde.');
        if ($sinCupo !== null) {
            return $sinCupo;
        }
        $tope = Config::getInt('EXCLUSION_MAX_PENDIENTES', $maxPendientes);
        if ($repo->pendientesEnTotal() >= $tope) {
            // Without this line nobody would know the form closed: the people it turns away only see a 429.
            Logger::getInstance()->warning('Formulario de exclusión cerrado: la cola llegó a su tope', ['tope' => $tope]);

            return $this->demasiados('Hay muchas solicitudes por revisar. Prueba más tarde.', 3600);
        }

        return null;
    }
}
