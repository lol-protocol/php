<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/** Reading, searching, updating and deleting natural people. */
class PhoneDirectoryManagerV2NaturalTest extends PhoneDirectoryManagerV2Case
{
    public function testGetNaturalPerson(): void
    {
        $id = $this->owner->addNaturalPerson(new PhoneDirectoryEntry('JOHNSON, Mary', 'US', '456 Oak Avenue'));

        $found = $this->owner->getNaturalPerson($id);

        $this->assertNotNull($found);
        $this->assertEquals('Johnson, Mary', $found->getFormattedName());
    }

    public function testFindNaturalPeopleByName(): void
    {
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('WILLIAMS, Robert', 'US', '321 Pine Drive'));
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('WILLIAMS, Patricia', 'US', '654 Elm Lane'));

        $this->assertCount(2, $this->owner->findNaturalPeopleByName('WILLIAMS'));
    }

    public function testFindNaturalPeopleByStreet(): void
    {
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('MILLER, Betty', 'US', '246 Spruce Lane'));
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('WILSON, Charles', 'US', '246 Spruce Lane'));
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('MOORE, Dorothy', 'US', '467 Birch Avenue'));

        $this->assertCount(2, $this->owner->findNaturalPeopleByStreet('246 Spruce Lane'));
    }

    public function testFindNaturalPersonByPhone(): void
    {
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry(
            fullName: 'TAYLOR, George',
            countryCode: 'US',
            street: '654 Walnut Road',
            phoneNumber: '555-567-8901'
        ));

        $found = $this->owner->findNaturalPersonByPhone('555-567-8901');

        $this->assertNotNull($found);
        $this->assertEquals('Taylor, George', $found->getFormattedName());
    }

    public function testGetAllNaturalPeople(): void
    {
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('DAVIS, Jennifer', 'US', '987 Chestnut Avenue'));
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('THOMPSON, Edward', 'US', '246 Hickory Street'));
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('JACKSON, Susan', 'US', '890 Poplar Lane'));

        $this->assertCount(3, $this->owner->getAllNaturalPeople());
    }

    public function testSearchNaturalPeopleByCriteria(): void
    {
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('WHITE, Donald', 'US', '123 Sycamore Street', '555-789-0123'));
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('HARRIS, Christine', 'US', '456 Laurel Avenue', '555-890-1234'));

        $this->assertCount(1, $this->owner->searchNaturalPeople(['name' => 'WHITE']));
    }

    public function testSearchRejectsTheOtherKindOfEntitysCriteria(): void
    {
        // 'businessName' is a juridical criterion: it used to be dropped and every person came back.
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('WHITE, Donald', 'US', '123 Sycamore Street'));

        $this->expectException(\InvalidArgumentException::class);
        $this->owner->searchNaturalPeople(['businessName' => 'White']);
    }

    public function testUpdateNaturalPerson(): void
    {
        $id = $this->owner->addNaturalPerson(new PhoneDirectoryEntry('MARTIN, Michael', 'US', '789 Magnolia Road'));

        $updated = new PhoneDirectoryEntry(
            fullName: 'MARTIN, Michael S.',
            countryCode: 'US',
            street: '789 Magnolia Road, Apt. 10',
            id: $id
        );

        $this->assertTrue($this->owner->updateNaturalPerson($updated));
        $this->assertSame('MARTIN, Michael S.', $this->owner->getNaturalPerson($id)?->getRawName());
    }

    public function testDeleteNaturalPerson(): void
    {
        $id = $this->owner->addNaturalPerson(new PhoneDirectoryEntry('THOMAS, Richard', 'US', '567 Locust Boulevard'));

        $this->assertNotNull($this->owner->getNaturalPerson($id));

        $this->assertTrue($this->owner->deleteNaturalPerson($id));
        $this->assertNull($this->owner->getNaturalPerson($id));
    }
}
