<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/** Updating, deleting, clearing and counting entries. */
class PhoneDirectoryDatabaseChangesTest extends PhoneDirectoryDatabaseCase
{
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

    public function testDeleteEntry(): void
    {
        $entry = new PhoneDirectoryEntry('WHITE, Donald', 'US', '123 Sycamore Street');
        $id = $this->database->insert($entry);

        $this->assertEquals(1, $this->database->count());

        $result = $this->database->delete($id);

        $this->assertTrue($result);
        $this->assertEquals(0, $this->database->count());
        $this->assertNull($this->database->findById($id));
    }

    public function testClearDatabase(): void
    {
        $entry1 = new PhoneDirectoryEntry('ANDERSON, John', 'US', '123 Main Street');
        $entry2 = new PhoneDirectoryEntry('BAKER, Sarah', 'US', '456 Oak Avenue');

        $this->database->insert($entry1);
        $this->database->insert($entry2);

        $this->assertEquals(2, $this->database->count());

        $result = $this->database->clear();

        $this->assertTrue($result);
        $this->assertEquals(0, $this->database->count());
    }

    public function testCountEntries(): void
    {
        $this->assertEquals(0, $this->database->count());

        $entry1 = new PhoneDirectoryEntry('SMITH, John', 'US', '123 Main Street');
        $entry2 = new PhoneDirectoryEntry('JOHNSON, Mary', 'US', '456 Oak Avenue');

        $this->database->insert($entry1);
        $this->assertEquals(1, $this->database->count());

        $this->database->insert($entry2);
        $this->assertEquals(2, $this->database->count());
    }
}
