<?php

declare(strict_types=1);

namespace App\Controllers\POS;

use App\Controllers\BaseController;
use App\Repositories\POS\CatalogoRepository;

/** Atributo (color, size, material) — 5-digit id. */
class AtributoController extends BaseController
{
    private function repo(): CatalogoRepository
    {
        return new CatalogoRepository($this->db());
    }

    /**
     * @param array<string, mixed> $params
     */
    public function show(array $params = []): string
    {
        $repo = $this->repo();
        return $this->mostrarSiExiste($params, $repo->atributo(...), 'pos/atributo/show', 'atributo');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function productos(array $params = []): string
    {
        $repo = $this->repo();
        return $this->mostrarSiExiste($params, $repo->atributo(...), 'pos/atributo/productos', 'atributo',
            fn(int $id) => ['productos' => $repo->productosConAtributo($id)]);
    }
}
