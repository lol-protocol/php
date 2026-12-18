<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Persona;

use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;

/**
 * The owner marking a persona as alive or dead.
 *
 * Part of App\Controllers\Genealogy\PersonaController (its constants and state): it only holds the methods.
 */
trait MarcaViva
{
    /**
     * The owner's page to say whether a persona is alive (personas.viva): "si" and "no" override
     * what the dates say, "deducir" goes back to the dates. Anyone else is asked for the
     * credentials (401), as on a collection's edit page: the persona is public, so asking
     * confirms nothing. The form posts to this same URL.
     *
     * @param array<string, mixed> $params
     */
    public function viva(array $params = []): string
    {
        $denegado = $this->exigirMetodo('GET', 'HEAD', 'POST') ?? $this->exigirPropietario(ocultar: false);
        if ($denegado !== null) {
            return $denegado;
        }

        $id = $this->validateId($params['id'] ?? null);
        if ($id === null) {
            return $this->handleBadRequest('Identificador inválido');
        }

        $repo = $this->repo();
        $persona = $repo->find((int)$id);
        if ($persona === null) {
            $destino = self::movida('persona', $repo->aliasDe(...), self::codigoDe('viva'))((int)$id);
            return $destino === null ? $this->handleNotFound() : $this->redirect($destino, 301);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->guardarMarcaViva($repo, (int)$id);
        }

        return view('genealogy/persona/privacidad', [
            'persona' => $persona,
            'marca' => $repo->marcaViva((int)$id),
            // What a visitor gets for this persona right now, whatever the reason.
            'comoLaVe' => (new PersonaRepository($this->db(), Privacidad::publica()))->find((int)$id),
        ]);
    }

    private function guardarMarcaViva(PersonaRepository $repo, int $id): string
    {
        if (!$this->validateCsrfToken()) {
            return $this->handleForbidden();
        }

        $valor = $this->postString('viva');
        if (!array_key_exists($valor, self::MARCAS)) {
            return $this->handleBadRequest('Valor inválido');
        }

        $repo->fijarViva($id, self::MARCAS[$valor]);
        // The id and the new value only: never a name.
        log_info('personas.viva changed', ['persona_id' => $id, 'viva' => $valor]);
        $this->flash('Guardado.');

        return $this->redirect(accion('persona', $id, 5));
    }
}
