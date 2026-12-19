<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * What the Database tests share: the engines to run on and an in-memory SQLite connection.
 */
abstract class PruebaDeDatabase extends TestCase
{
    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected function db(): Database
    {
        return new Database('sqlite::memory:');
    }
}
