<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use PHPUnit\Framework\TestCase;
use Tests\Support\EnCadaMotor;

/** Lo común de las pruebas del repositorio de solicitudes: una persona con su solicitud y otra aparte, en cada motor. */
abstract class PruebaDeSolicitudRepository extends TestCase
{
    use EnCadaMotor;

    protected const ELLA = 6128479601;
    protected const OTRA = 6128479604;
}
