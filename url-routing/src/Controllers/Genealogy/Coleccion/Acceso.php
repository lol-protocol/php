<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Coleccion;

use App\Repositories\Genealogy\ColeccionRepository;

/**
 * Who may open a collection and drawing its page.
 *
 * Part of App\Controllers\Genealogy\ColeccionController (its constants and state): it only holds the methods.
 */
trait Acceso
{
    private function repo(): ColeccionRepository
    {
        return new ColeccionRepository($this->db(), $this->privacidad());
    }

    /**
     * The tree the request asks for, or the response that refuses it: 400 for
     * a bad id, 404 when missing, and, when the tree is private (or
     * $soloPropietario) and the request isn't the owner's, a 404 for a private
     * tree or a 401 for the edit page or the GEDCOM of a public one.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>|string the colección row, or the response to send instead
     */
    private function accesible(array $params, bool $soloPropietario = false): array|string
    {
        $id = $this->validateId($params['id'] ?? null);
        if ($id === null) {
            return $this->handleBadRequest('Identificador inválido');
        }

        $coleccion = $this->repo()->find((int)$id);
        if ($coleccion === null) {
            return $this->handleNotFound();
        }

        if ($soloPropietario || !$coleccion['publica']) {
            $denegado = $this->exigirPropietario(ocultar: !$coleccion['publica']);
            if ($denegado !== null) {
                return $denegado;
            }
        }

        return $coleccion;
    }

    /**
     * @param array<string, mixed> $params
     */
    private function renderAccesible(array $params, string $view, bool $soloPropietario = false): string
    {
        $coleccion = $this->accesible($params, $soloPropietario);
        if (is_string($coleccion)) {
            return $coleccion;
        }

        return view($view, [
            'coleccion' => $coleccion,
            'personas' => $this->repo()->personas((int)$coleccion['id']),
        ]);
    }
}
