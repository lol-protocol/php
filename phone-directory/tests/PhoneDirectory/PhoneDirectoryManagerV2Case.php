<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Manager\PhoneDirectoryManagerV2;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** Fixture of the PhoneDirectoryManagerV2 tests: a manager over in-memory databases. */
abstract class PhoneDirectoryManagerV2Case extends TestCase
{
    protected PhoneDirectoryManagerV2 $manager;

    /** A manager whose natural-person database reads everything stored (the default one hides what may be a living person). */
    protected PhoneDirectoryManagerV2 $owner;

    protected function setUp(): void
    {
        $this->manager = new PhoneDirectoryManagerV2();
        $this->manager->getNaturalDatabase()->createTable();
        $this->manager->getJuridicalDatabase()->createTable();

        $this->owner = self::ownerManager();
    }

    protected function tearDown(): void
    {
        $this->owner->disconnect();
    }

    protected static function ownerManager(): PhoneDirectoryManagerV2
    {
        return new PhoneDirectoryManagerV2(
            naturalDatabase: new PhoneDirectoryPDODatabase('sqlite::memory:', privacy: Privacy::forOwner())
        );
    }
}
