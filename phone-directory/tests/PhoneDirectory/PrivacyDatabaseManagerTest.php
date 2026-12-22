<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PhoneDirectory\Manager\PhoneDirectoryManagerV2;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;
use PhoneDirectory\RecordLinker;

/** The default database, the manager and the linker never reveal the living. */
class PrivacyDatabaseManagerTest extends PrivacyDatabaseCase
{
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testADatabaseBuiltWithoutSayingWhoIsAskingHidesTheLiving(string $dsn, ?string $user, ?string $password): void
    {
        [, $owner] = $this->loaded($dsn, $user, $password);
        $forgetful = new PhoneDirectoryPDODatabase($dsn, $user, $password);

        $this->assertTrue($forgetful->getPrivacy()->hidesLiving());
        $this->assertSame([], $forgetful->findBySourceDirectory(self::RECENT), 'forgetting hides too much, never too little');
        $this->assertCount(4, $owner->getAll());
        $forgetful->disconnect();
        $owner->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testTheManagerAnswersWithWhatItsDatabaseMayShow(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $manager = new PhoneDirectoryManagerV2(naturalDatabase: $visitor);

        $this->assertSame(['GARCÍA LÓPEZ, José'], self::names($manager->findNaturalPeopleByName('garcia')));
        $this->assertNull($manager->findNaturalPersonByPhone('555-0002'));
        $this->assertCount(1, $manager->getAllNaturalPeople());
        $this->assertNull($manager->getNaturalPerson($ids['recent']));
        $visitor->disconnect();
        $owner->disconnect();
    }

    /** Joining a person's entries from two editions builds a profile neither had: the same rule applies. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testNoLinkInvolvesAnEntryThatMayBeAlive(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner] = $this->loaded($dsn, $user, $password);
        $all = $owner->getAll();

        $this->assertCount(1, (new RecordLinker(minimumScore: 0.3, privacy: Privacy::forOwner()))->link($all), 'the owner can link García 1930 with García 1975');
        $this->assertSame([], (new RecordLinker(minimumScore: 0.3, privacy: Privacy::forVisitors(self::today())))->link($all));
        $this->assertSame([], (new RecordLinker(minimumScore: 0.3))->link($all), 'the default is the visitor');
        $visitor->disconnect();
        $owner->disconnect();
    }
}
