<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\ExclusionSolicitud;

/**
 * The confirmation: a notice and back to the form.
 *
 * Part of App\Controllers\Genealogy\ExclusionSolicitudController (its constants and state): it only holds the methods.
 */
trait Confirmacion
{
    /**
     * The one answer to a request, the same for every id: the form again, with a notice. It repeats nothing of what was
     * sent, and does not promise an e-mail: a request that is not stored (no such persona, one already open) gets none.
     */
    private function confirmar(string $id): string
    {
        return $this->redirigirConAviso('Recibimos la solicitud y una persona la revisará. Si hace falta algo más, te escribirá al correo que dejaste.', '/q/' . $id . '/');
    }
}
