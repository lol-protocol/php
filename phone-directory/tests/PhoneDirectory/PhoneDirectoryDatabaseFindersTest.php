<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/** The finders by name and street, and the accent-insensitive search. */
class PhoneDirectoryDatabaseFindersTest extends PhoneDirectoryDatabaseCase
{
    use TestDatabases;
    use TemporaryFiles;

    public function testFindByName(): void
    {
        $entry1 = new PhoneDirectoryEntry('SMITH, John', 'US', '123 Main Street');
        $entry2 = new PhoneDirectoryEntry('SMITH, Mary', 'US', '456 Oak Avenue');
        $entry3 = new PhoneDirectoryEntry('JOHNSON, Robert', 'US', '789 Pine Road');

        $this->database->insert($entry1);
        $this->database->insert($entry2);
        $this->database->insert($entry3);

        $results = $this->database->findByName('SMITH');

        $this->assertCount(2, $results);
    }

    public function testTextWithInvisibleOrOddBlanksIsFoundByPlainText(): void
    {
        $this->database->insert(new PhoneDirectoryEntry("Ana Mar\u{200B}tín", 'US', "Calle  Mayor\t12"));
        $this->database->insert(new PhoneDirectoryEntry('JONES, Ann', 'US', "2\u{00A0}Elm Lane"));
        $this->database->insert(new PhoneDirectoryEntry("GARCÍA, Jose\u{0301}", 'US', 'Calle Sol 3'));

        $this->assertCount(1, $this->database->findByName('martin'));
        $this->assertCount(1, $this->database->findByStreet('calle mayor 12'));
        $this->assertCount(1, $this->database->findByStreet('2 elm lane'));
        $this->assertCount(1, $this->database->findByName('josé'));
    }

    public function testFindByStreet(): void
    {
        $entry1 = new PhoneDirectoryEntry('ANDERSON, John', 'US', '123 Main Street');
        $entry2 = new PhoneDirectoryEntry('BAKER, Sarah', 'US', '456 Main Street');
        $entry3 = new PhoneDirectoryEntry('GARCIA, María', 'US', '789 Oak Avenue');

        $this->database->insert($entry1);
        $this->database->insert($entry2);
        $this->database->insert($entry3);

        $results = $this->database->findByStreet('Main Street');

        $this->assertCount(2, $results);
    }

    public function testSearchIsAccentInsensitive(): void
    {
        $this->database->insert(new PhoneDirectoryEntry('GARCÍA LÓPEZ, José', 'ES', 'Calle Mayor 12'));

        $this->assertCount(1, $this->database->findByName('garcia'));
        $this->assertCount(1, $this->database->findByName('García'));
        $this->assertCount(1, $this->database->findByStreet('calle mayor'));
        $this->assertCount(1, $this->database->search(['name' => 'jose']));
    }

    public function testAccentInsensitiveSearchIsBackfilledForExistingRows(): void
    {
        $file = $this->temporaryFile();
        self::createLegacyDatabase($file, 'José García');

        $database = self::peopleDatabase("sqlite:{$file}");

        $this->assertCount(1, $database->findByName('garcia'));
        $database->disconnect();
    }
}
