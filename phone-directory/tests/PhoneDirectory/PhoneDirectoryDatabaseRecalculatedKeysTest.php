<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Privacy;
use PHPUnit\Framework\TestCase;

/** Vaciar full_name_folded y llamar a createTable() recalcula las claves de una base ya creada (ver el README). */
class PhoneDirectoryDatabaseRecalculatedKeysTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'phonedir');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    private function recalculatedWith(PhoneDirectoryEntry $entry): PhoneDirectoryPDODatabase
    {
        $database = new PhoneDirectoryPDODatabase("sqlite:{$this->file}", privacy: Privacy::forOwner());
        $database->createTable();
        $database->insert($entry);
        (new \PDO("sqlite:{$this->file}"))->exec("UPDATE phone_directory SET surname_soundex = 'X000', full_name_folded = NULL");
        $database->createTable();

        return $database;
    }

    public function testRecalculatingTheKeysKeepsTheOneOfTheLanguage(): void
    {
        $database = $this->recalculatedWith(new PhoneDirectoryEntry(fullName: 'Juan Valdez Ruiz', countryCode: 'MX', street: 'Calle Hidalgo 4', language: 'es'));

        $this->assertCount(1, $database->findBySurnameSound('Valdez'));
        $this->assertCount(1, $database->findBySurnameSound('Baldez', 'es'), 'the key of the language is still there');
    }

    /** full_name ("Juan García López") ya no dice cuál es el primer apellido; raw_name ("GARCÍA LÓPEZ, Juan"), sí. */
    public function testRecalculatingTheKeysReadsTheNameAsItWasWritten(): void
    {
        $database = $this->recalculatedWith(new PhoneDirectoryEntry('GARCÍA LÓPEZ, Juan', 'US', '1 Main Street'));

        $this->assertCount(1, $database->findBySurnameSound('García'));
        $this->assertSame([], $database->findBySurnameSound('López'));
    }
}
