<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Repositories\Genealogy\SucesoRepository;

/** Suceso (event) — 9-digit id. */
class SucesoController extends BaseController
{
    /**
     * @param array<string, mixed> $params
     */
    public function show(array $params = []): string
    {
        $repo = new SucesoRepository($this->db(), $this->privacidad());
        return $this->mostrarSiExiste($params, $repo->find(...), 'genealogy/suceso/show', 'suceso',
            fn(int $id) => ['participantes' => $repo->participantes($id), 'registros' => $repo->registros($id)]);
    }
}
