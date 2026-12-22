<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/** Connecting, inserting and reading entities. */
class JuridicalEntityDatabaseCrudTest extends JuridicalEntityDatabaseCase
{
    public function testDatabaseConnection(): void
    {
        $this->assertTrue($this->database->isConnected());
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

    public function testFindByIdReturnsNullWhenMissing(): void
    {
        $this->assertNull($this->database->findById(999));
    }

    public function testGetAll(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Alpha Corp', street: '1 A St'));
        $this->database->insert(new JuridicalEntity(businessName: 'Beta Corp', street: '2 B St'));
        $this->database->insert(new JuridicalEntity(businessName: 'Gamma Corp', street: '3 C St'));

        $this->assertCount(3, $this->database->getAll());
    }

    public function testInsertBatch(): void
    {
        $entities = [
            new JuridicalEntity(businessName: 'Alpha Corp', street: '1 A St'),
            new JuridicalEntity(businessName: 'Beta Corp', street: '2 B St'),
            new JuridicalEntity(businessName: 'Gamma Corp', street: '3 C St'),
        ];

        $count = $this->database->insertBatch($entities);

        $this->assertEquals(3, $count);
        $this->assertEquals(3, $this->database->count());
    }

    public function testInsertBatchCountReflectsOnlyMatchingEntityType(): void
    {
        // A mistakenly mixed-type array must not be counted as if every row were inserted.
        $entities = [
            new JuridicalEntity(businessName: 'Alpha Corp', street: '1 A St'),
            new PhoneDirectoryEntry('SMITH, John', 'US', '2 B St'),
            new JuridicalEntity(businessName: 'Gamma Corp', street: '3 C St'),
        ];

        $count = $this->database->insertBatch($entities);

        $this->assertEquals(2, $count);
        $this->assertEquals(2, $this->database->count());
    }
}
