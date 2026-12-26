<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Coleccion;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Support\Privacidad;

/**
 * The edit page of a collection, where the owner publishes it or makes it private again, and changes who is in it (Composicion) and its texts (Textos).
 *
 * Part of App\Controllers\Genealogy\ColeccionController (its constants and state): it only holds the methods.
 */
trait Visibilidad
{
    /**
     * /{id}/2/ — a tree is private until the owner says otherwise (migration 023). Its forms post to this same URL:
     * `publica` = "si" or "no", `cambio` (see guardarPersonas()) or `nombre` (see guardarTextos()).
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

        return $this->paginaSinEnviar(fn(): string => $this->paginaDeEdicion($coleccion)) ?? match (true) {
            isset($_POST['cambio']) => $this->guardarPersonas($id),
            isset($_POST['nombre']) => $this->guardarTextos($coleccion),
            default => $this->guardarVisibilidad($id),
        };
    }

    /**
     * @param array<string, mixed> $coleccion
     * @param array{nombre: string, descripcion: string}|null $valores the texts that were sent, null to show the stored ones
     * @param array<string, string> $errores field => message
     */
    private function paginaDeEdicion(array $coleccion, ?array $valores = null, array $errores = [], bool $porConfirmar = false): string
    {
        $id = (int)$coleccion['id'];

        return view('genealogy/coleccion/editar', [
            'coleccion' => $coleccion,
            'valores' => $valores ?? ['nombre' => (string)$coleccion['nombre'], 'descripcion' => (string)$coleccion['descripcion']],
            'errores' => $errores, 'porConfirmar' => $porConfirmar, 'maxNombre' => self::MAX_NOMBRE, 'maxDescripcion' => self::MAX_DESCRIPCION,
            'personas' => $this->repo()->personas($id),
            // How many of them a visitor can see right now, in this tree or by any other way.
            'visibles' => count(array_filter(
                (new ColeccionRepository($this->db(), Privacidad::publica()))->personas($id),
                static fn(array $persona): bool => !$persona['oculta']
            )),
        ] + $this->candidatas($id));
    }

    private function guardarVisibilidad(int $id): string
    {
        $valor = $this->textoPost('publica');
        if (!in_array($valor, ['si', 'no'], true)) {
            return $this->peticionIncorrecta('Valor inválido');
        }

        $this->repo()->fijarPublica($id, $valor === 'si');
        // The id and the new value only: never the tree's name.
        log_info('colecciones.publica changed', ['coleccion_id' => $id, 'publica' => $valor]);

        return $this->redirigirConAviso($valor === 'si' ? 'La colección ya es pública.' : 'La colección ya es privada.', accion('coleccion', $id, 2));
    }
}
