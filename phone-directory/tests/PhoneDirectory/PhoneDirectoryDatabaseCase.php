<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** Fixture of the PhoneDirectoryPDODatabase tests: an in-memory database as the owner. */
abstract class PhoneDirectoryDatabaseCase extends TestCase
{
    protected PhoneDirectoryPDODatabase $database;

    protected function setUp(): void
    {
        $this->database = new PhoneDirectoryPDODatabase('sqlite::memory:', privacy: Privacy::forOwner());
        $this->database->connect();
        $this->database->createTable();
    }

    protected function tearDown(): void
    {
        $this->database->disconnect();
    }
}
