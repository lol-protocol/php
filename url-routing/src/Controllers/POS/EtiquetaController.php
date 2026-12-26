<?php

declare(strict_types=1);

namespace App\Controllers\POS;

use App\Controllers\BaseController;
use App\Repositories\POS\CatalogoRepository;

/** Etiqueta (tag) — 6-digit id. */
class EtiquetaController extends BaseController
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
        return $this->mostrarSiExiste($params, $repo->etiqueta(...), 'pos/etiqueta/show', 'etiqueta');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function productos(array $params = []): string
    {
        $repo = $this->repo();
        return $this->mostrarSiExiste($params, $repo->etiqueta(...), 'pos/etiqueta/productos', 'etiqueta',
            fn(int $id) => ['productos' => $repo->productosConEtiqueta($id)]);
    }
}
