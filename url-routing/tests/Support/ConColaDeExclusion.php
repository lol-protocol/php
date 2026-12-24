<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Repositories\Genealogy\ExclusionRepository;

/**
 * Para las pruebas de extremo a extremo de las exclusiones (junto a ConPeticiones): el repositorio sobre su base y
 * la cola vacía antes de cada prueba. El índice de la migración 018 deja una sola solicitud abierta por persona, y
 * todas las pruebas usan la misma.
 */
trait ConColaDeExclusion
{
    protected function setUp(): void
    {
        $this->db()->execute('DELETE FROM exclusion_contacto');
        $this->db()->execute('DELETE FROM exclusion_evento');
        $this->db()->execute('DELETE FROM exclusion');
    }

    protected function repo(): ExclusionRepository
    {
        return new ExclusionRepository($this->db());
    }
}
