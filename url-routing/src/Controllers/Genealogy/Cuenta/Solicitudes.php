<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Cuenta;

use App\Repositories\Genealogy\SolicitudRepository;

/**
 * The data requests of the account and the action taken on a persona.
 *
 * Part of App\Controllers\Genealogy\CuentaController (its constants and state): it only holds the methods.
 */
trait Solicitudes
{
    use AccionesDeSolicitud;

    /**
     * /0/4/ — the solicitudes of access, correction or erasure of a persona's data that anyone made at /s/{id}/. The owner
     * reads them here, answers by e-mail (docs/SOLICITUDES.md: check who asks first) and closes each one as answered
     * or refused. Closing gives, changes and erases nothing: that is done with bin/persona.php. The forms post to this URL:
     * `accion` is «cerrar» (the default), «entrega» (makes a delivery with a key for the persona of a pending solicitud) or
     * «simular» (shows what correcting a field would do, and changes nothing: doing it stays in bin/persona.php).
     *
     * @param array<string, mixed> $params
     */
    public function solicitudes(array $params = []): string
    {
        $repo = new SolicitudRepository($this->db());
        $respuesta = $this->exigirMetodo('GET', 'HEAD', 'POST')
            ?? $this->exigirPropietario(ocultar: false)
            ?? $this->paginaSinEnviar(static fn(): string => view('genealogy/cuenta/solicitudes', ['solicitudes' => $repo->todas()]));
        if ($respuesta !== null) {
            return $respuesta;
        }

        $accion = $this->postString('accion', 'cerrar');
        if ($accion === 'entrega' || $accion === 'simular') {
            return $this->accionSobreLaPersona($repo, $accion);
        }

        $enviada = $this->decisionEnviada('solicitud', SolicitudRepository::CIERRES);
        if ($enviada === null) {
            return $this->handleBadRequest('Solicitud o decisión inválidas');
        }
        [$numero, $decision, $nota] = $enviada;
        if (!$repo->cerrar($numero, $decision, $nota)) {
            return $this->handleNotFound('No hay una solicitud pendiente con ese número');
        }

        // The number and the decision only: never who asked nor what they wrote.
        log_info('solicitud de datos cerrada', ['solicitud' => $numero, 'decision' => $decision]);
        $this->flash("Solicitud n.º {$numero}: " . SolicitudRepository::CIERRES[$decision] . '.');

        return $this->redirect(cuenta(4));
    }
}
