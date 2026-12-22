<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Manager\PhoneDirectoryManagerV2;

/** Statistics and adding entries without importing a file first. */
class PhoneDirectoryManagerV2SetupTest extends PhoneDirectoryManagerV2Case
{
    public function testStatisticsWithoutJuridicalEntities(): void
    {
        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('SMITH, John', 'US', '123 Main Street'));

        $stats = $this->owner->getStatistics();

        $this->assertSame(1, $stats['total']);
        $this->assertSame(1, $stats['natural_people']);
        $this->assertNull($stats['ratio_natural_to_juridical']);
    }

    public function testStatisticsOnEmptyDirectory(): void
    {
        $stats = $this->manager->getStatistics();

        $this->assertSame(0, $stats['total']);
        $this->assertNull($stats['ratio_natural_to_juridical']);
    }

    public function testAddNaturalPersonWorksWithoutCallingProcessFileFirst(): void
    {
        // Only processFile() used to create both tables; every other method failed with "no such
        // table" the first time it was called on a fresh manager.
        $manager = new PhoneDirectoryManagerV2();

        $id = $manager->addNaturalPerson(new PhoneDirectoryEntry('SMITH, John', 'US', '123 Main Street'));

        $this->assertGreaterThan(0, $id);
        // Stored, but with no directory year a visitor (the manager's default) cannot see or count it.
        $this->assertSame(0, $manager->getTotalCount());
        $this->assertSame([], $manager->getNaturalDatabase()->findByName('Smith'));
    }

    public function testFindNaturalPeopleByNameWorksWithoutCallingProcessFileFirst(): void
    {
        $this->assertSame([], self::ownerManager()->findNaturalPeopleByName('Smith'));
    }

    public function testAddJuridicalEntityWorksWithoutCallingProcessFileFirst(): void
    {
        $manager = new PhoneDirectoryManagerV2();

        $id = $manager->addJuridicalEntity(new JuridicalEntity(businessName: 'Farmacia Central', street: 'Calle Luna 3'));

        $this->assertGreaterThan(0, $id);
    }

    public function testTotalCount(): void
    {
        $this->assertSame(0, $this->owner->getTotalCount());

        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('ANDERSON, John', 'US', '123 Main Street'));
        $this->assertSame(1, $this->owner->getTotalCount());

        $this->owner->addNaturalPerson(new PhoneDirectoryEntry('BAKER, Sarah', 'US', '456 Oak Avenue'));
        $this->assertSame(2, $this->owner->getTotalCount());
        $this->assertSame(2, $this->owner->getTotalNaturalPeopleCount());
    }
}
