<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Repositories\Genealogy\OrganizacionRepository;

/** Organizacion (archive, parish...) — 5-digit id. */
class OrganizacionController extends BaseController
{
    private function repo(): OrganizacionRepository
    {
        return new OrganizacionRepository($this->db(), $this->privacidad());
    }

    /**
     * @param array<string, mixed> $params
     */
    public function show(array $params = []): string
    {
        $repo = $this->repo();
        return $this->mostrarSiExiste($params, $repo->find(...), 'genealogy/organizacion/show', 'organizacion');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function miembros(array $params = []): string
    {
        $repo = $this->repo();
        return $this->mostrarSiExiste($params, $repo->find(...), 'genealogy/organizacion/miembros', 'organizacion',
            fn(int $id) => ['miembros' => $repo->miembros($id)]);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function registros(array $params = []): string
    {
        $repo = $this->repo();
        return $this->mostrarSiExiste($params, $repo->find(...), 'genealogy/organizacion/registros', 'organizacion',
            fn(int $id) => ['registros' => $repo->registros($id)]);
    }
}
