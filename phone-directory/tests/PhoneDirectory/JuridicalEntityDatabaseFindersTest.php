<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;

/** The finders by business name, street, phone and type. */
class JuridicalEntityDatabaseFindersTest extends JuridicalEntityDatabaseCase
{
    public function testFindByBusinessName(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Farmacia Central', street: '123 Main Street'));
        $this->database->insert(new JuridicalEntity(businessName: 'Farmacia Águila', street: '456 Oak Avenue'));
        $this->database->insert(new JuridicalEntity(businessName: 'Hotel Plaza', street: '789 Pine Road'));

        $results = $this->database->findByBusinessName('Farmacia');

        $this->assertCount(2, $results);
    }

    public function testFindByStreet(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Café Luna', street: '123 Main Street'));
        $this->database->insert(new JuridicalEntity(businessName: 'Panadería Sol', street: '456 Main Street'));
        $this->database->insert(new JuridicalEntity(businessName: 'Ferretería Norte', street: '789 Oak Avenue'));

        $results = $this->database->findByStreet('Main Street');

        $this->assertCount(2, $results);
    }

    public function testFindByPhone(): void
    {
        $entity = new JuridicalEntity(
            businessName: 'Restaurante El Sol',
            street: '321 Pine Drive',
            phoneNumber: '555-456-7890'
        );

        $this->database->insert($entity);
        $found = $this->database->findByPhone('555-456-7890');

        $this->assertNotNull($found);
        $this->assertEquals('Restaurante El Sol', $found->getBusinessName());
    }

    public function testFindByBusinessType(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Farmacia Central', street: '1 A St', businessType: 'pharmacy'));
        $this->database->insert(new JuridicalEntity(businessName: 'Farmacia Águila', street: '2 B St', businessType: 'pharmacy'));
        $this->database->insert(new JuridicalEntity(businessName: 'Hotel Plaza', street: '3 C St', businessType: 'hotel'));

        $results = $this->database->findByBusinessType('pharmacy');

        $this->assertCount(2, $results);
    }

    public function testSearchIsAccentInsensitive(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Farmacia Águila', street: 'Calle Mayor 12'));

        $this->assertCount(1, $this->database->findByBusinessName('aguila'));
        $this->assertCount(1, $this->database->search(['businessName' => 'AGUILA']));
    }
}
