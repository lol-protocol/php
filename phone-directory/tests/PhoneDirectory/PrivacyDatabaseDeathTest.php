<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/** A recorded death makes an entry visible, unless a relative who may be alive shares it. */
class PrivacyDatabaseDeathTest extends PrivacyDatabaseCase
{
    // --- a person recorded as dead -------------------------------------------------------------------------

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testARecordedDeathMakesTheEntryVisibleToVisitorsThroughEveryFinder(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $this->assertNull($visitor->findById($ids['recent']));

        $this->assertTrue($owner->markDeceased($ids['recent'], 1975, 'Esquela, La Vanguardia, 12/03/1975'));

        $this->assertSame('GARCÍA RUIZ, José', $visitor->findById($ids['recent'])?->getRawName());
        $this->assertSame(1975, $visitor->findById($ids['recent'])?->getDeceasedYear());
        $this->assertSame(['GARCÍA LÓPEZ, José', 'GARCÍA RUIZ, José'], self::names($visitor->findByName('garcia')));
        $this->assertSame(['GARCÍA RUIZ, José'], self::names($visitor->findBySourceDirectory(self::RECENT)));
        $this->assertSame(['GARCÍA LÓPEZ, José', 'GARCÍA RUIZ, José'], self::names($visitor->findBySurnameSound('Garcia', 'es')));
        $this->assertCount(2, $visitor->getAll());
        $this->assertSame(['GARCÍA RUIZ, José'], self::names($visitor->search(['street' => 'calle mayor 12', 'name' => 'ruiz'])));
        // The other recent entries are still hidden: the mark is per person.
        $this->assertNull($visitor->findById($ids['recentOnly']));
        $this->assertSame([], $visitor->findByName('martin'));
        $visitor->disconnect();
        $owner->disconnect();
    }

    /** Neither a recent directory nor an old one shows someone who died less than Privacy::YEARS_SINCE_DEATH years ago. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testARecentDeathHidesTheEntryFromEveryFinder(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $this->assertNotNull($visitor->findById($ids['old']));
        $owner->markDeceased($ids['old'], 1976, 'Esquela');
        $owner->markDeceased($ids['recentOnly'], 1988, 'Esquela');

        foreach (['old', 'recentOnly'] as $key) {
            $this->assertNull($visitor->findById($ids[$key]));
        }
        $this->assertSame([], $visitor->findByName('garcia'));
        $this->assertSame([], $visitor->findBySourceDirectory(self::OLD));
        $this->assertSame([], $visitor->findBySurnameSound('Garcia', 'es'));
        $this->assertNull($visitor->findByPhone('555-0001'));
        $this->assertSame([], $visitor->getAll());
        $this->assertSame([], $visitor->search(['street' => 'calle mayor 12']));
        $this->assertCount(4, $owner->getAll(), 'the owner sees it all');
        $visitor->disconnect();
        $owner->disconnect();
    }

    /** The first row for a number is the recent García, now visible; the old one must not be lost behind it. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAMarkedEntryDoesNotHideTheOtherOneThatSharesItsPhoneNumber(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $owner->markDeceased($ids['recentOnly'], 1975, 'Acta de defunción n.º 5, Registro Civil de Madrid');

        $this->assertSame('MARTÍN SOTO, Ana', $visitor->findByPhone('555-0002')?->getRawName());
        $this->assertNotNull($visitor->findByPhone('555-0001'));
        $visitor->disconnect();
        $owner->disconnect();
    }

    /** A recorded death must not hand out the address or phone of a relative who may be alive. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testARecordedDeathStaysHiddenWhileARelativeWhoMayBeAliveSharesItsAddressOrPhone(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $sameStreet = $owner->insert(new PhoneDirectoryEntry(fullName: 'MARTÍN SOTO, Luis', countryCode: 'ES', street: 'CALLE LUNA 3', phoneNumber: '555-0099', sourceDirectoryId: self::RECENT, language: 'es'));
        $samePhone = $owner->insert(new PhoneDirectoryEntry(fullName: 'SOTO PRIETO, Rosa', countryCode: 'ES', street: 'Calle Mar 8', phoneNumber: '555-0002', sourceDirectoryId: self::RECENT, language: 'es'));

        $owner->markDeceased($ids['recentOnly'], 1975, 'Acta de defunción n.º 5');

        $this->assertNull($visitor->findById($ids['recentOnly']), 'relatives live at the same address, written in capitals, and phone');
        $this->assertSame([], $visitor->findByName('martin soto'));
        $this->assertNull($visitor->findByPhone('555-0002'));
        $this->assertSame([], self::names($visitor->findByStreet('calle luna')));
        $this->assertSame([], self::names($visitor->findBySourceDirectory(self::RECENT)));
        $this->assertSame(['GARCÍA LÓPEZ, José'], self::names($visitor->getAll()));
        $this->assertSame('MARTÍN SOTO, Ana', $owner->findById($ids['recentOnly'])?->getRawName(), 'the owner sees it all');

        // Once the relatives are recorded as dead too, nobody who may be alive is left at that address or phone.
        $owner->markDeceased($sameStreet, 1975, 'Esquela');
        $this->assertNull($visitor->findById($ids['recentOnly']), 'the phone is still shared with Rosa');
        $owner->markDeceased($samePhone, 1975, 'Esquela');
        $this->assertSame('MARTÍN SOTO, Ana', $visitor->findById($ids['recentOnly'])?->getRawName());
        $this->assertCount(4, $visitor->getAll());
        $visitor->disconnect();
        $owner->disconnect();
    }

    /** The same phone number in an old directory is not a living relative, and an old entry never depended on the mark. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAnOldDirectoryEntryIsNotHiddenByARelativeInARecentOne(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $owner->markDeceased($ids['old'], 1935, 'Esquela');

        $this->assertSame('GARCÍA LÓPEZ, José', $visitor->findById($ids['old'])?->getRawName(), 'its directory is old enough: the recent García with the same phone changes nothing');
        $this->assertSame('GARCÍA LÓPEZ, José', $visitor->findByPhone('555-0001')?->getRawName());
        $visitor->disconnect();
        $owner->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testTakingTheMarkBackHidesTheEntryAgain(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $owner->markDeceased($ids['recent'], 1975, 'Esquela');
        $this->assertNotNull($visitor->findById($ids['recent']));

        $this->assertTrue($owner->clearDeceased($ids['recent']));

        $this->assertNull($visitor->findById($ids['recent']));
        $this->assertNull($owner->findById($ids['recent'])?->getDeceasedYear());
        $this->assertNull($owner->getDeceasedEvidence($ids['recent']), 'the evidence goes with the mark');
        $visitor->disconnect();
        $owner->disconnect();
    }
}
