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
    /** The one answer to a request, the same for every id: the form again, with a notice. */
    private function confirmar(string $id): string
    {
        $this->flash('Recibimos la solicitud y una persona la revisará. No guardamos un contacto, así que no habrá respuesta por este medio.');

        return $this->redirect('/q/' . $id . '/');
    }
}
