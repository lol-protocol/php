<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Repositories\Genealogy\RegistroRepository;

/** Registro (documentary record) — 8-digit id. */
class RegistroController extends BaseController
{
    private function repo(): RegistroRepository
    {
        return new RegistroRepository($this->db(), $this->privacidad());
    }

    /**
     * @param array<string, mixed> $params
     */
    public function show(array $params = []): string
    {
        $repo = $this->repo();
        return $this->mostrarSiExiste($params, $repo->find(...), 'genealogy/registro/show', 'registro',
            fn(int $id) => ['sucesos' => $repo->sucesos($id)]);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function fuente(array $params = []): string
    {
        $repo = $this->repo();
        return $this->mostrarSiExiste($params, $repo->find(...), 'genealogy/registro/fuente', 'registro');
    }
}
