<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Nucleo\Config;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Seguridad\RateLimiter;
use App\Support\Web\ErrorPage;

/**
 * /q/{id}/ — anyone can ask for a persona not to be shown: the person, a direct relative if they died, or a proxy.
 * It only starts a request: it hides nothing until the reviewer verifies it in /x/.
 *
 * It answers the same whoever the id is. The form is a 200 for any persona-shaped id; sending it gives the same
 * confirmation whether the persona exists, whether a request on her is already open, or whether the request was a
 * bot's. Otherwise this page would say which persona exist and which are excluded, which is what an exclusion
 * protects. The only answers that differ are the ones that do not depend on the persona: a bad form (422), a wrong
 * CSRF token (403), or too many requests (429).
 *
 * It asks for nothing but two closed lists (who is asking, and why): no name, no contact, no free text, no proof.
 * The proof is not sent through here (question 34 of PREGUNTAS-PARA-ABOGADO.md is still open), and with no contact
 * there is nobody to answer: the confirmation says so.
 */
class ExclusionSolicitudController extends BaseController
{
    /** A request a visitor may send per hour (EXCLUSION_MAX_POR_HORA). One hour is RateLimiter::VENTANA_MAXIMA. */
    private const MAX_POR_HORA = 3;
    /** Requests waiting for a decision before the form stops taking more (EXCLUSION_MAX_PENDIENTES). */
    private const MAX_PENDIENTES = 200;
    /** The form's decoy field: invisible to a person, filled by a bot that fills every field. */
    private const CAMPO_TRAMPA = 'sitio_web';
    /** Who is on the event: this one is nobody the site knows. */
    private const ACTOR = 'formulario';

    /**
     * @param array<string, mixed> $params
     */
    public function pedir(array $params = []): string
    {
        $denegado = $this->exigirMetodo('GET', 'HEAD', 'POST');
        if ($denegado !== null) {
            return $denegado;
        }

        // The shape of the id, never whether it exists.
        $id = (string)($params['ruta'][0] ?? '');
        if (!ctype_digit($id) || $id[0] === '0' || ServiceLocator::getInstance()->getRouter()->typeForLength(strlen($id)) !== 'persona') {
            return $this->handleNotFound();
        }

        $datos = ['id' => $id, 'errores' => [], 'valores' => []];
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return view('genealogy/exclusion/pedir', $datos);
        }
        if (!$this->validateCsrfToken()) {
            return $this->handleForbidden();
        }

        if ($this->postString(self::CAMPO_TRAMPA) !== '') {
            // A bot: the same answer a person gets, without storing anything.
            return $this->confirmar($id);
        }

        $valores = ['solicitante' => $this->postString('solicitante'), 'motivo' => $this->postString('motivo')];
        $errores = [];
        foreach (['solicitante' => ExclusionRepository::SOLICITANTES, 'motivo' => ExclusionRepository::MOTIVOS] as $campo => $lista) {
            if (!in_array($valores[$campo], $lista, true)) {
                $errores[$campo] = 'Elige una de las opciones.';
            }
        }
        if ($errores !== []) {
            http_response_code(422);
            return view('genealogy/exclusion/pedir', ['errores' => $errores, 'valores' => $valores] + $datos);
        }

        $limitador = RateLimiter::getInstance();
        if (!$limitador->isAllowed('exclusion:' . $limitador->getClientIp(), Config::getInt('EXCLUSION_MAX_POR_HORA', self::MAX_POR_HORA), RateLimiter::VENTANA_MAXIMA)) {
            return $this->demasiados('Enviaste varias solicitudes en esta hora. Prueba más tarde.', $limitador->retryAfter());
        }
        $repo = new ExclusionRepository($this->db());
        if ($repo->pendientesEnTotal() >= Config::getInt('EXCLUSION_MAX_PENDIENTES', self::MAX_PENDIENTES)) {
            return $this->demasiados('Hay muchas solicitudes por revisar. Prueba más tarde.', 3600);
        }

        $persona = (int)$id;
        if ($repo->personaExiste($persona) && !$repo->abiertaPara($persona)) {
            $repo->solicitar(bin2hex(random_bytes(16)), $persona, $valores['solicitante'], $valores['motivo'], self::ACTOR);
            // That a request arrived, and nothing of it: not the persona, who asked nor why.
            log_info('exclusión solicitada');
        }

        return $this->confirmar($id);
    }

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
