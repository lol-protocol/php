<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * Lo común de las pruebas de SolicitudRepository: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeSolicitudRepository extends TestCase
{
    protected const ELLA = 6128479601;
    protected const OTRA = 6128479604;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }
}
