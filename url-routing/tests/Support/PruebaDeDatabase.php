<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;

/**
 * What the Database tests share: the engines to run on and an in-memory SQLite connection.
 */
abstract class PruebaDeDatabase extends TestCase
{
    use EnCadaMotor;

    protected function db(): Database
    {
        return new Database('sqlite::memory:');
    }
}
