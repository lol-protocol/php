<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Repositories\Genealogy\ExclusionRepository;

/**
 * Lo común de las pruebas de ExclusionRepository: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeExclusionTransiciones extends PruebaDeExclusionRepository
{
    protected function dar(ExclusionRepository $repo, string $paso): bool
    {
        return match ($paso) {
            'verificar' => $repo->verificar('s-1', 'Cédula.', 'revisor-1', self::T0 + 60),
            'rechazar' => $repo->rechazar('s-1', 'otra', 'revisor-1', self::T0 + 60),
            'revocar' => $repo->revocar('s-1', 'propietario', self::T0 + 60),
        };
    }
}
