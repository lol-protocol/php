<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** The finders by name and street, and the accent-insensitive search. */
class PhoneDirectoryDatabaseFindersTest extends PhoneDirectoryDatabaseCase
{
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
        $file = tempnam(sys_get_temp_dir(), 'phonedir_');
        try {
            $legacy = new \PDO("sqlite:{$file}");
            $legacy->exec('CREATE TABLE phone_directory (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                street TEXT NOT NULL,
                phone_number TEXT,
                record_date DATETIME DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )');
            $legacy->exec("INSERT INTO phone_directory (full_name, street) VALUES ('José García', '123 Main Street')");
            $legacy = null;

            $database = new PhoneDirectoryPDODatabase("sqlite:{$file}", privacy: Privacy::forOwner());
            $database->createTable();

            $this->assertCount(1, $database->findByName('garcia'));
            $database->disconnect();
        } finally {
            unlink($file);
        }
    }
}
