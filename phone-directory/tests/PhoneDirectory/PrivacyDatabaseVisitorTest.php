<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProviderExternal;

/** What a visitor gets from each finder, by id and by a reused phone number. */
class PrivacyDatabaseVisitorTest extends PrivacyDatabaseCase
{
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAVisitorOnlyGetsTheOldDirectoriesFromEveryFinder(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor] = $this->loaded($dsn, $user, $password);

        $this->assertSame(['GARCÍA LÓPEZ, José'], self::names($visitor->findByName('garcia')));
        $this->assertSame(['GARCÍA LÓPEZ, José'], self::names($visitor->findByStreet('calle mayor')));
        $this->assertSame(['GARCÍA LÓPEZ, José'], self::names($visitor->findBySurnameSound('Garcia', 'es')));
        $this->assertSame(['GARCÍA LÓPEZ, José'], self::names($visitor->getAll()));
        $this->assertSame(['GARCÍA LÓPEZ, José'], self::names($visitor->search([])), 'no criteria means everything allowed');
        $this->assertSame(['GARCÍA LÓPEZ, José'], self::names($visitor->search(['name' => 'garcia'])));
        $this->assertSame([], $visitor->findByName('martin'), 'a recent entry cannot be found by its name');
        $this->assertSame([], $visitor->findByStreet('luna'));
        $this->assertSame([], $visitor->search(['phone' => '555-0002']));
        $this->assertSame(['GARCÍA LÓPEZ, José'], self::names($visitor->findBySourceDirectory(self::OLD)));
        $this->assertSame([], $visitor->findBySourceDirectory(self::RECENT));
        $visitor->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAVisitorCannotFetchAHiddenEntryByItsId(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, , $ids] = $this->loaded($dsn, $user, $password);

        $this->assertSame('GARCÍA LÓPEZ, José', $visitor->findById($ids['old'])?->getRawName());
        $this->assertNull($visitor->findById($ids['recent']));
        $this->assertNull($visitor->findById($ids['noSource']), 'no directory, no known year: hidden');
        $visitor->disconnect();
    }

    /** The first row for a number can be a hidden one: the lookup must go on to the next. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAPhoneNumberReusedInALaterEditionStillFindsTheOldEntry(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);

        $this->assertSame('GARCÍA LÓPEZ, José', $visitor->findByPhone('555-0001')?->getRawName());
        $this->assertNull($visitor->findByPhone('555-0002'), 'only a recent entry has this number');
        $this->assertNotNull($owner->findByPhone('555-0002'));
        $this->assertNotNull($owner->findByPhone('555-0001'));
        $visitor->disconnect();
    }
}
