<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** What each entity keeps when it is inserted, read and updated; the rest is CommonDatabaseTests. */
class PhoneDirectoryDatabaseCrudTest extends PhoneDirectoryDatabaseCase
{
    use CommonDatabaseTests;

    protected static function threeEntities(): array
    {
        return [
            new PhoneDirectoryEntry('TAYLOR, George', 'US', '654 Walnut Road'),
            new PhoneDirectoryEntry('DAVIS, Jennifer', 'US', '987 Chestnut Avenue'),
            new PhoneDirectoryEntry('THOMPSON, Edward', 'US', '246 Hickory Street'),
        ];
    }

    protected static function foreignEntity(): object
    {
        return new JuridicalEntity(businessName: 'Alpha Corp', street: '1 A St');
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

    public function testUpdateEntry(): void
    {
        $entry = new PhoneDirectoryEntry('JACKSON, Susan', 'US', '890 Poplar Lane');
        $id = $this->database->insert($entry);

        $entry->setId($id);
        $updated = new PhoneDirectoryEntry(
            fullName: 'JACKSON, Susan K.',
            countryCode: 'US',
            street: '890 Poplar Lane, Unit B',
            phoneNumber: '555-678-9012',
            id: $id
        );

        $result = $this->database->update($updated);

        $this->assertTrue($result);
        $found = $this->database->findById($id);
        $this->assertEquals('Jackson, Susan K.', $found->getFormattedName());
    }
}
