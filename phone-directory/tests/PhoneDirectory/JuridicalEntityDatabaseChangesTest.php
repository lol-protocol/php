<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;

/** Updating, deleting, counting and clearing entities. */
class JuridicalEntityDatabaseChangesTest extends JuridicalEntityDatabaseCase
{
    public function testUpdateEntity(): void
    {
        $entity = new JuridicalEntity(businessName: 'Old Name', street: '1 A St');
        $id = $this->database->insert($entity);

        $updated = new JuridicalEntity(
            businessName: 'New Name',
            street: '1 A St, Unit B',
            phoneNumber: '555-999-0000',
            id: $id
        );

        $result = $this->database->update($updated);

        $this->assertTrue($result);
        $found = $this->database->findById($id);
        $this->assertEquals('New Name', $found->getBusinessName());
        $this->assertEquals('555-999-0000', $found->getPhoneNumber());
    }

    public function testUpdateWithoutIdThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->database->update(new JuridicalEntity(businessName: 'No Id', street: '1 A St'));
    }

    public function testDeleteEntity(): void
    {
        $id = $this->database->insert(new JuridicalEntity(businessName: 'To Delete', street: '1 A St'));

        $this->assertEquals(1, $this->database->count());

        $result = $this->database->delete($id);

        $this->assertTrue($result);
        $this->assertEquals(0, $this->database->count());
        $this->assertNull($this->database->findById($id));
    }

    public function testCountEntities(): void
    {
        $this->assertEquals(0, $this->database->count());

        $this->database->insert(new JuridicalEntity(businessName: 'Alpha Corp', street: '1 A St'));
        $this->assertEquals(1, $this->database->count());

        $this->database->insert(new JuridicalEntity(businessName: 'Beta Corp', street: '2 B St'));
        $this->assertEquals(2, $this->database->count());
    }

    public function testClearDatabase(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Alpha Corp', street: '1 A St'));
        $this->database->insert(new JuridicalEntity(businessName: 'Beta Corp', street: '2 B St'));

        $this->assertEquals(2, $this->database->count());

        $result = $this->database->clear();

        $this->assertTrue($result);
        $this->assertEquals(0, $this->database->count());
    }
}
