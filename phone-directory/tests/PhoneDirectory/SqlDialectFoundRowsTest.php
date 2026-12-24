<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\SqlDialect;

class SqlDialectFoundRowsTest extends TestCase
{
    public function testTheMysqlOptionIsFoundWhenTheExtensionIsLoaded(): void
    {
        if (!extension_loaded('pdo_mysql')) {
            $this->assertNull(SqlDialect::mysqlFoundRowsAttribute());
            return;
        }

        $this->assertIsInt(SqlDialect::mysqlFoundRowsAttribute());
    }

    public function testConnectingToSqliteDoesNotAskForTheMysqlOption(): void
    {
        $pdo = SqlDialect::connect('sqlite::memory:');

        $this->assertSame('sqlite', $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
    }
}
