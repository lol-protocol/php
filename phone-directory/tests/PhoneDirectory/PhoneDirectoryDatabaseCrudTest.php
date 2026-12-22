<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** Connecting, creating the table, inserting and reading entries. */
class PhoneDirectoryDatabaseCrudTest extends PhoneDirectoryDatabaseCase
{
    public function testDatabaseConnection(): void
    {
        $this->assertTrue($this->database->isConnected());
    }

    public function testCreateTable(): void
    {
        $this->database->disconnect();
        $db = new PhoneDirectoryPDODatabase('sqlite::memory:', privacy: Privacy::forOwner());
        $db->connect();
        $db->createTable();
        $this->assertTrue($db->isConnected());
    }

    public function testInsertEntry(): void
    {
        $entry = new PhoneDirectoryEntry(
            fullName: 'SMITH, John',
            countryCode: 'US',
            street: '123 Main Street',
            phoneNumber: '555-123-4567'
        );

        $id = $this->database->insert($entry);

        $this->assertGreaterThan(0, $id);
        $this->assertEquals(1, $this->database->count());
    }

    public function testFindById(): void
    {
        $entry = new PhoneDirectoryEntry(
            fullName: 'JOHNSON, Mary',
            countryCode: 'US',
            street: '456 Oak Avenue',
            phoneNumber: '555-234-5678'
        );

        $id = $this->database->insert($entry);
        $found = $this->database->findById($id);

        $this->assertNotNull($found);
        $this->assertEquals('Johnson, Mary', $found->getFormattedName());
        $this->assertEquals('456 Oak Avenue', $found->getStreet());
    }

    public function testGetAll(): void
    {
        $entry1 = new PhoneDirectoryEntry('MILLER, Betty', 'US', '246 Elm Lane');
        $entry2 = new PhoneDirectoryEntry('WILSON, Charles', 'US', '913 Birch Street');
        $entry3 = new PhoneDirectoryEntry('MOORE, Dorothy', 'US', '467 Spruce Avenue');

        $this->database->insert($entry1);
        $this->database->insert($entry2);
        $this->database->insert($entry3);

        $all = $this->database->getAll();

        $this->assertCount(3, $all);
    }

    public function testInsertBatch(): void
    {
        $entries = [
            new PhoneDirectoryEntry('TAYLOR, George', 'US', '654 Walnut Road'),
            new PhoneDirectoryEntry('DAVIS, Jennifer', 'US', '987 Chestnut Avenue'),
            new PhoneDirectoryEntry('THOMPSON, Edward', 'US', '246 Hickory Street'),
        ];

        $count = $this->database->insertBatch($entries);

        $this->assertEquals(3, $count);
        $this->assertEquals(3, $this->database->count());
    }
}
