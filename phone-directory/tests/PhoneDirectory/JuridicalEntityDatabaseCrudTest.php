<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/** What each entity keeps when it is inserted, read and updated; the rest is CommonDatabaseTests. */
class JuridicalEntityDatabaseCrudTest extends JuridicalEntityDatabaseCase
{
    use CommonDatabaseTests;

    protected static function threeEntities(): array
    {
        return [
            new JuridicalEntity(businessName: 'Alpha Corp', street: '1 A St'),
            new JuridicalEntity(businessName: 'Beta Corp', street: '2 B St'),
            new JuridicalEntity(businessName: 'Gamma Corp', street: '3 C St'),
        ];
    }

    protected static function foreignEntity(): object
    {
        return new PhoneDirectoryEntry('SMITH, John', 'US', '2 B St');
    }

    public function testInsertEntity(): void
    {
        $entity = new JuridicalEntity(
            businessName: 'Farmacia Central',
            street: '123 Main Street',
            phoneNumber: '555-123-4567'
        );

        $id = $this->database->insert($entity);

        $this->assertGreaterThan(0, $id);
        $this->assertEquals(1, $this->database->count());
    }

    public function testFindById(): void
    {
        $entity = new JuridicalEntity(
            businessName: 'Banco Nacional',
            street: '456 Oak Avenue',
            legalName: 'Banco Nacional S.A.',
            businessType: 'bank'
        );

        $id = $this->database->insert($entity);
        $found = $this->database->findById($id);

        $this->assertNotNull($found);
        $this->assertEquals('Banco Nacional', $found->getBusinessName());
        $this->assertEquals('Banco Nacional S.A.', $found->getLegalName());
        $this->assertEquals('456 Oak Avenue', $found->getStreet());
    }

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
}
