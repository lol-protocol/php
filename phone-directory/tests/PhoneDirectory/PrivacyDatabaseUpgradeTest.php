<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Privacy;
use PhoneDirectory\RecordLinker;

/** Updates leave the mark alone, the linker uses it and an old database is upgraded. */
class PrivacyDatabaseUpgradeTest extends PrivacyDatabaseCase
{
    /** Editing an entry must not publish or hide a person by accident, and a stored entry cannot carry a mark in. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testUpdateAndInsertLeaveTheMarkAlone(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $owner->markDeceased($ids['recent'], 1975, 'Esquela');

        $edited = $owner->findById($ids['recent']);
        $this->assertNotNull($edited);
        $this->assertTrue($owner->update($edited));
        $this->assertSame(1975, $owner->findById($ids['recent'])?->getDeceasedYear(), 'update() keeps the mark');
        $this->assertNotNull($visitor->findById($ids['recent']));

        $unchecked = $owner->insert((new PhoneDirectoryEntry(
            fullName: 'RUIZ, Pablo',
            countryCode: 'ES',
            street: 'Calle Sol 9',
            phoneNumber: '555-0004',
            sourceDirectoryId: self::RECENT,
            language: 'es'
        ))->withDeceasedYear(1999));
        $this->assertNull($owner->findById($unchecked)?->getDeceasedYear(), 'insert() does not store a death nobody documented');
        $this->assertNull($visitor->findById($unchecked));
        $visitor->disconnect();
        $owner->disconnect();
    }

    /** Joining the entries of a person who is recorded as dead builds no profile of someone who may be alive. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testARecordedDeathLetsTheLinkerJoinThatPersonsEditions(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $owner->markDeceased($ids['recent'], 1975, 'Esquela');

        $links = (new RecordLinker(minimumScore: 0.3, privacy: Privacy::forVisitors(self::today())))->link($owner->getAll());

        $this->assertCount(1, $links);
        $this->assertSame($ids['recent'], $links[0]->later->getId());
        $visitor->disconnect();
        $owner->disconnect();
    }

    /** A database from before phone_key gets both keys rebuilt, or a relative written another way would go unnoticed. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testTheStreetKeyIsFilledInAnOldDatabase(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $owner->insert(new PhoneDirectoryEntry(fullName: 'MARTÍN SOTO, Luis', countryCode: 'ES', street: 'C/ Otra 9', phoneNumber: '+34 555 0002', sourceDirectoryId: self::RECENT, language: 'es'));
        $owner->markDeceased($ids['recentOnly'], 1975, 'Esquela');
        $pdo = new \PDO($dsn, $user, $password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('UPDATE phone_directory SET phone_key = NULL');
        $this->assertNotNull($visitor->findById($ids['recentOnly']), 'without the key the relative goes unnoticed');

        $owner->createTable();

        $this->assertNull($visitor->findById($ids['recentOnly']));
        $this->assertSame([], $visitor->findByName('martin soto'));
        $visitor->disconnect();
        $owner->disconnect();
    }

    /** A database made before the columns existed gets them the next time createTable() runs. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testADatabaseFromBeforeTheMarkExistedIsUpgraded(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $pdo = new \PDO($dsn, $user, $password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('ALTER TABLE phone_directory DROP COLUMN deceased_year');
        $pdo->exec('ALTER TABLE phone_directory DROP COLUMN deceased_evidence');

        $owner->createTable();

        $this->assertNull($owner->findById($ids['old'])?->getDeceasedYear());
        $this->assertTrue($owner->markDeceased($ids['recent'], 1975, 'Esquela'));
        $this->assertNotNull($visitor->findById($ids['recent']));
        $this->assertCount(4, $owner->getAll(), 'the rows that were there are still there');
        $visitor->disconnect();
        $owner->disconnect();
    }
}
