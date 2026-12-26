<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Controllers\Genealogy\Coleccion\Acceso;
use App\Controllers\Genealogy\Coleccion\Composicion;
use App\Controllers\Genealogy\Coleccion\Textos;
use App\Controllers\Genealogy\Coleccion\Visibilidad;
use App\Support\Dominio\GedcomExporter;

/**
 * Coleccion (family tree) — 7-digit id. A public tree is open to anyone; a
 * private one (publica = false) is for the owner only and answers 404 to
 * everyone else, so it cannot be told apart from an id that doesn't exist. The
 * edit page and the GEDCOM are owner-only too; on a public tree, which is known
 * to exist, they ask for the token instead.
 */
class ColeccionController extends BaseController
{
    use Acceso;
    use Composicion;
    use Textos;
    use Visibilidad;

    /** How many personas to add are listed at once; past that, the page asks to search by name. */
    private const CANDIDATAS = 50;

    /** How long the texts the owner writes may be, in characters. */
    private const MAX_NOMBRE = 200;
    private const MAX_DESCRIPCION = 5000;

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
     * Downloads the tree as GEDCOM 5.5.1. Only the owner: a file with the whole tree is what makes copying it easy
     * (option D of EVALUACION-DE-IMPACTO.md).
     *
     * @param array<string, mixed> $params
     */
    public function exportar(array $params = []): string
    {
        $coleccion = $this->accesible($params, soloPropietario: true);
        if (is_string($coleccion)) {
            return $coleccion;
        }

        $id = (int)$coleccion['id'];
        $gedcom = (new GedcomExporter())->export($this->repo()->personasParaExportar($id), $coleccion['nombre']);

        header('Content-Type: text/vnd.familysearch.gedcom; charset=UTF-8');
        header("Content-Disposition: attachment; filename=\"coleccion-{$id}.ged\"");

        return $gedcom;
    }
}
