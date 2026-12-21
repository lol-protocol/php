<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Controllers\Genealogy\Persona\MarcaViva;
use App\Controllers\Genealogy\Persona\Pestanas;
use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Privacidad;

/**
 * Persona — 10-digit id. A living persona is hidden from anyone but the owner
 * (see Privacidad): its page still exists, so a link from a tree doesn't break,
 * but it carries no name, dates, relatives or events. Hiding only the name
 * would not be enough: a living person's parents and events identify them.
 */
class PersonaController extends BaseController
{
    use Pestanas;
    use MarcaViva;

    /** What the owner's form may send for personas.viva: yes, no, or "deduce it from the dates". */
    private const MARCAS = ['si' => true, 'no' => false, 'deducir' => null];

    private function repo(): PersonaRepository
    {
        return new PersonaRepository($this->db(), $this->privacidad());
    }

    /**
     * @param array<string, mixed> $params
     */
    public function show(array $params = []): string
    {
        return $this->pestana($params, null, 'show',
            static fn(PersonaRepository $repo, int $id): array => ['vinculos' => $repo->vinculos($id), 'cronologia' => $repo->cronologia($id)],
            ['vinculos' => [], 'cronologia' => []]);
    }
}
