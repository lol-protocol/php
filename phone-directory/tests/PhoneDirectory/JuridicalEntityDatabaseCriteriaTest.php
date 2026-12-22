<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;

/** Search by criteria. */
class JuridicalEntityDatabaseCriteriaTest extends JuridicalEntityDatabaseCase
{
    public function testSearchByCriteria(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Farmacia Central', street: '456 Laurel Avenue', phoneNumber: '555-890-1234', businessType: 'pharmacy'));
        $this->database->insert(new JuridicalEntity(businessName: 'Hotel Plaza', street: '789 Magnolia Avenue', phoneNumber: '555-901-2345', businessType: 'hotel'));
        $this->database->insert(new JuridicalEntity(businessName: 'Banco Central', street: '567 Locust Boulevard', businessType: 'bank'));

        $this->assertCount(1, $this->database->search(['businessName' => 'Farmacia']));
        $this->assertCount(2, $this->database->search(['street' => 'Avenue']));
        $this->assertCount(1, $this->database->search(['phone' => '555-901-2345']));
        $this->assertCount(1, $this->database->search(['businessType' => 'pharmacy']));
    }

    public function testSearchWithEmptyCriteriaReturnsAll(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Alpha Corp', street: '1 A St'));
        $this->database->insert(new JuridicalEntity(businessName: 'Beta Corp', street: '2 B St'));

        $this->assertCount(2, $this->database->search([]));
    }

    public function testSearchRejectsCriteriaItDoesNotKnow(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Farmacia Central', street: '456 Laurel Avenue'));

        // 'name' is the person database's key; here it is 'businessName'. It used to be ignored and
        // search() returned every row.
        try {
            $this->database->search(['name' => 'Farmacia']);
            $this->fail("search() accepted the unknown criterion 'name'");
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('name', $e->getMessage());
            $this->assertStringContainsString('businessName, street, phone, businessType', $e->getMessage());
        }
    }

    public function testSearchTreatsEmptyValuesAsNoCriterionButZeroAsAValue(): void
    {
        $this->database->insert(new JuridicalEntity(businessName: 'Farmacia Central', street: '456 Laurel Avenue', phoneNumber: '555-890-1234'));
        $this->database->insert(new JuridicalEntity(businessName: 'Hotel Plaza', street: '789 Magnolia Avenue', phoneNumber: '0'));

        $this->assertCount(2, $this->database->search(['businessName' => '']));

        $found = $this->database->search(['phone' => '0']);
        $this->assertCount(1, $found);
        $this->assertSame('Hotel Plaza', $found[0]->getBusinessName());
    }
}
