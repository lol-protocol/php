<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Controllers\Genealogy\Coleccion\Acceso;
use App\Repositories\Genealogy\ColeccionRepository;
use App\Support\Dominio\GedcomExporter;

/**
 * Coleccion (family tree) — 7-digit id. A public tree is open to anyone; a
 * private one (publica = false) is for the owner only and answers 404 to
 * everyone else, so it cannot be told apart from an id that doesn't exist. The
 * edit page is owner-only too; on a public tree, which is known to exist, it
 * asks for the token instead.
 */
class ColeccionController extends BaseController
{
    use Acceso;

    /**
     * @param array<string, mixed> $params
     */
    public function show(array $params = []): string
    {
        return $this->renderAccesible($params, 'genealogy/coleccion/show');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function vista(array $params = []): string
    {
        return $this->renderAccesible($params, 'genealogy/coleccion/vista');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function editar(array $params = []): string
    {
        return $this->renderAccesible($params, 'genealogy/coleccion/editar', soloPropietario: true);
    }

    /**
     * Downloads the tree as GEDCOM 5.5.1.
     *
     * @param array<string, mixed> $params
     */
    public function exportar(array $params = []): string
    {
        $coleccion = $this->accesible($params);
        if (is_string($coleccion)) {
            return $coleccion;
        }

        $id = (int)$coleccion['id'];
        $gedcom = (new GedcomExporter())->export($this->repo()->personasParaExportar($id), $coleccion['nombre']);

        header('Content-Type: text/vnd.familysearch.gedcom; charset=UTF-8');
        // A file for whoever asked for it, not a page for a search engine.
        header('X-Robots-Tag: noindex');
        header("Content-Disposition: attachment; filename=\"coleccion-{$id}.ged\"");

        return $gedcom;
    }
}
