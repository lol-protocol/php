<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Coleccion;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Support\Privacidad;

/**
 * The edit page of a collection, where the owner publishes it or makes it private again, and changes who is in it (Composicion).
 *
 * Part of App\Controllers\Genealogy\ColeccionController (its constants and state): it only holds the methods.
 */
trait Visibilidad
{
    /**
     * /{id}/2/ — a tree is private until the owner says otherwise (migration 023). Its forms post to this same URL:
     * `publica` = "si" or "no", or `cambio` (see guardarPersonas()).
     *
     * @param array<string, mixed> $params
     */
    public function editar(array $params = []): string
    {
        // Who asks is checked with the tree in hand (see accesible()): a private one answers 404, not 401.
        $coleccion = $this->exigirMetodoDeFormulario() ?? $this->accesible($params, soloPropietario: true);
        if (is_string($coleccion)) {
            return $coleccion;
        }

        $id = (int)$coleccion['id'];
        return $this->paginaSinEnviar(fn(): string => view('genealogy/coleccion/editar', [
            'coleccion' => $coleccion,
            'personas' => $this->repo()->personas($id),
            // How many of them a visitor can see right now, in this tree or by any other way.
            'visibles' => count(array_filter(
                (new ColeccionRepository($this->db(), Privacidad::publica()))->personas($id),
                static fn(array $persona): bool => !$persona['oculta']
            )),
        ] + $this->candidatas($id))) ?? (isset($_POST['cambio']) ? $this->guardarPersonas($id) : $this->guardarVisibilidad($id));
    }

    private function guardarVisibilidad(int $id): string
    {
        $valor = $this->postString('publica');
        if (!in_array($valor, ['si', 'no'], true)) {
            return $this->handleBadRequest('Valor inválido');
        }

        $this->repo()->fijarPublica($id, $valor === 'si');
        // The id and the new value only: never the tree's name.
        log_info('colecciones.publica changed', ['coleccion_id' => $id, 'publica' => $valor]);

        return $this->redirectConAviso($valor === 'si' ? 'La colección ya es pública.' : 'La colección ya es privada.', accion('coleccion', $id, 2));
    }
}
