<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * Lo común de las pruebas de Migrator: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeMigrator extends TestCase
{
    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }
}
