<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Repositories\Genealogy\GrupoRepository;

/** Grupo (surname) — 6-digit id. */
class GrupoController extends BaseController
{
    private function repo(): GrupoRepository
    {
        return new GrupoRepository($this->db(), $this->privacidad());
    }

    /**
     * One of the grupo's pages: the standard read action (see mostrarSiExiste()) with what $datos lists about it. A grupo that
     * was merged into another leads to the same page of the one that stays ($accion is that page's code, null for its own).
     *
     * @param array<string, mixed> $params
     * @param callable(GrupoRepository, int): array<string, mixed> $datos
     */
    private function pagina(array $params, string $vista, ?int $accion, callable $datos): string
    {
        $repo = $this->repo();

        return $this->mostrarSiExiste($params, $repo->find(...), "genealogy/grupo/{$vista}", 'grupo',
            static fn(int $id): array => $datos($repo, $id), self::movida('grupo', $repo->aliasDe(...), $accion));
    }

    /**
     * @param array<string, mixed> $params
     */
    public function show(array $params = []): string
    {
        return $this->pagina($params, 'show', null, static fn(GrupoRepository $repo, int $id): array => ['dispersion' => $repo->dispersion($id)]);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function red(array $params = []): string
    {
        return $this->pagina($params, 'red', 1, static fn(GrupoRepository $repo, int $id): array => ['personas' => $repo->red($id)]);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function dispersion(array $params = []): string
    {
        return $this->pagina($params, 'dispersion', 2, static fn(GrupoRepository $repo, int $id): array => ['dispersion' => $repo->dispersion($id)]);
    }
}
