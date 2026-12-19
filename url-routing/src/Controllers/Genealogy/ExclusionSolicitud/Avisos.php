<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\ExclusionSolicitud;

use App\Support\Web\ErrorPage;

/**
 * The confirmation page and the answer of too many requests.
 *
 * Part of App\Controllers\Genealogy\ExclusionSolicitudController (its constants and state): it only holds the methods.
 */
trait Avisos
{
    /** The one answer to a request, the same for every id: the form again, with a notice. */
    private function confirmar(string $id): string
    {
        $this->flash('Recibimos la solicitud y una persona la revisará. No guardamos un contacto, así que no habrá respuesta por este medio.');

        return $this->redirect('/q/' . $id . '/');
    }

    /** A 429 with the reason in a sentence and when to try again. It does not depend on the persona. */
    private function demasiados(string $mensaje, int $segundos): string
    {
        http_response_code(429);
        header('Retry-After: ' . max(1, $segundos));

        return ErrorPage::page(429, 'Demasiadas solicitudes', htmlspecialchars($mensaje));
    }
}
