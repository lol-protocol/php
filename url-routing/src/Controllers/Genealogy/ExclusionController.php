<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Repositories\Genealogy\ExclusionPanel;
use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Seguridad\AccessPolicy;

/**
 * /x/ — the queue where an exclusion is verified, rejected or revoked. For the reviewer (REVISOR_TOKEN) and for the
 * owner, who may act as one; nobody else: without credentials it is a 401 (a 404 when no secret is set at all). The
 * reviewer is not the owner: this page is outside /0/, shows a person only as the id and the visitor's page, and the
 * actor of each event is «revisor» or «propietario». The forms post to this same URL, with the CSRF token.
 */
class ExclusionController extends BaseController
{
    /** The actions the forms send, and nothing else. */
    private const ACCIONES = ['verificar', 'rechazar', 'revocar'];

    /**
     * @param array<string, mixed> $params
     */
    public function index(array $params = []): string
    {
        $denegado = $this->exigirMetodo('GET', 'HEAD', 'POST') ?? $this->exigirRevisor();
        if ($denegado !== null) {
            return $denegado;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return view('genealogy/exclusion/panel', (new ExclusionPanel($this->db()))->cola());
        }
        if (!$this->validateCsrfToken()) {
            return $this->handleForbidden();
        }

        return $this->decidir(new ExclusionRepository($this->db()));
    }

    private function decidir(ExclusionRepository $repo): string
    {
        $accion = $this->postString('accion');
        $id = $this->postString('exclusion');
        if (!in_array($accion, self::ACCIONES, true) || $id === '' || strlen($id) > ExclusionRepository::ID_MAX) {
            return $this->handleBadRequest('Solicitud o acción inválidas');
        }

        $actor = AccessPolicy::esPropietario() ? 'propietario' : 'revisor';
        try {
            $cambio = match ($accion) {
                'verificar' => $repo->verificar($id, $this->postString('prueba'), $actor),
                'rechazar' => $repo->rechazar($id, $this->postString('razon'), $actor),
                default => $repo->revocar($id, $actor),
            };
        } catch (\InvalidArgumentException $e) {
            // The message names a field and why; it never holds what was typed.
            return $this->handleBadRequest($e->getMessage());
        }
        if (!$cambio) {
            return $this->handleNotFound('Esa solicitud no existe o ya no está en el estado que pide esa acción');
        }

        // The action and who did it only: never the proof, the reason nor the person.
        log_info('exclusión resuelta', ['accion' => $accion, 'actor' => $actor]);
        $this->flash(['verificar' => 'Verificada: la persona ya no se muestra.', 'rechazar' => 'Rechazada.', 'revocar' => 'Revocada: la persona se vuelve a mostrar.'][$accion]);

        return $this->redirect('/x/');
    }

    /**
     * Null when the reviewer (or the owner) is asking; otherwise the response that refuses (401 asking for the token,
     * 404 when there is none to ask for). Each request that proves who it is keeps its own session alive.
     */
    private function exigirRevisor(): ?string
    {
        if (!AccessPolicy::esRevisor()) {
            return AccessPolicy::pedirCredencialesRevisor();
        }

        AccessPolicy::esPropietario() ? AccessPolicy::recordar() : AccessPolicy::recordarRevisor();
        AccessPolicy::marcarPrivada();

        return null;
    }
}
