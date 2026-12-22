<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;

/** Fixture of the JuridicalEntityPDODatabase tests: an in-memory database. */
abstract class JuridicalEntityDatabaseCase extends TestCase
{
    protected JuridicalEntityPDODatabase $database;

    protected function setUp(): void
    {
        $this->database = new JuridicalEntityPDODatabase('sqlite::memory:');
        $this->database->connect();
        $this->database->createTable();
    }

    protected function tearDown(): void
    {
        $this->database->disconnect();
    }
}
