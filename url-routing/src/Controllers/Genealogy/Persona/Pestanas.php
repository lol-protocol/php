<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Persona;

use App\Repositories\Genealogy\PersonaRepository;

/**
 * The tabs of a persona page: ancestors, descendants, links and chronology.
 *
 * Part of App\Controllers\Genealogy\PersonaController (its constants and state): it only holds the methods.
 */
trait Pestanas
{
    use ConPestana;

    /**
     * @param array<string, mixed> $params
     */
    public function ascendencia(array $params = []): string
    {
        return $this->pestana($params, 'ascendencia', 'ascendencia',
            static fn(PersonaRepository $repo, int $id): array => ['ancestros' => $repo->ascendencia($id)],
            ['ancestros' => []]);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function descendencia(array $params = []): string
    {
        return $this->pestana($params, 'descendencia', 'descendencia',
            static fn(PersonaRepository $repo, int $id): array => ['descendientes' => $repo->descendencia($id)],
            ['descendientes' => []]);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function vinculos(array $params = []): string
    {
        return $this->pestana($params, 'vinculos', 'vinculos',
            static fn(PersonaRepository $repo, int $id): array => ['vinculos' => $repo->vinculos($id)],
            ['vinculos' => []]);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function cronologia(array $params = []): string
    {
        return $this->pestana($params, 'cronologia', 'cronologia',
            static fn(PersonaRepository $repo, int $id): array => ['eventos' => $repo->cronologia($id)],
            ['eventos' => []]);
    }
}
