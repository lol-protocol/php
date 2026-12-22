<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas del repositorio de solicitudes: una persona con su solicitud y otra aparte, en cada motor. */
abstract class PruebaDeSolicitudRepository extends TestCase
{
    protected const ELLA = 6128479601;
    protected const OTRA = 6128479604;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }
}
