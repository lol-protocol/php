<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** Entries and juridical entities survive a round trip, historical dates included. */
class CrossDatabaseEntriesTest extends CrossDatabaseCase
{
    #[DataProvider('databases')]
    public function testEntryRoundTripWithHistoricalDate(string $dsn, ?string $user, ?string $password): void
    {
        $this->rawConnection($dsn, $user, $password);
        $database = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $database->createTable();
        $database->createTable();

        $entry = new PhoneDirectoryEntry(
            fullName: 'GARCÍA LÓPEZ, José',
            countryCode: 'ES',
            street: 'Calle Mayor 12',
            phoneNumber: '555-123-4567',
            zone: 'Madrid',
            city: 'Madrid',
            recordDate: new \DateTime('1878-03-01 00:00:00'),
            sourceDirectoryId: 'es_1930_madrid',
            language: 'es',
            sourceLine: 42
        );
        $id = $database->insert($entry);

        $found = $database->findById($id);
        $this->assertEquals('GARCÍA LÓPEZ, José', $found->getRawName());
        $this->assertEquals(['García', 'López'], $found->getLastNames());
        $this->assertEquals('es', $found->getLanguage());
        $this->assertEquals('ES', $found->getCountryCode());
        $this->assertEquals('Madrid', $found->getCity());
        $this->assertEquals('1878-03-01', $found->getRecordDate()->format('Y-m-d'));
        $this->assertEquals('es_1930_madrid', $found->getSourceDirectoryId());
        $this->assertSame(42, $found->getSourceLine());

        $this->assertCount(1, $database->findBySourceDirectory('es_1930_madrid'));
        $this->assertCount(1, $database->findBySurnameSound('Garsia', 'es'));

        $this->assertTrue($database->update($found), 'saving an unchanged entry still reports success');
        $this->assertTrue($database->delete($id));
        $this->assertSame(0, $database->count());
        $database->disconnect();
    }

    #[DataProvider('databases')]
    public function testJuridicalEntityRoundTrip(string $dsn, ?string $user, ?string $password): void
    {
        $this->rawConnection($dsn, $user, $password);
        $database = new JuridicalEntityPDODatabase($dsn, $user, $password);
        $database->createTable();
        $database->createTable();

        $id = $database->insert(new JuridicalEntity(
            businessName: 'FARMACIA CENTRAL',
            street: 'Calle Luna 3',
            businessType: 'farmacia',
            phoneNumber: '555-444-5555',
            recordDate: new \DateTime('1930-06-15 00:00:00'),
            countryCode: 'es',
            sourceDirectoryId: 'es_1930_madrid',
            sourceLine: 7
        ));

        $found = $database->findById($id);
        $this->assertEquals('FARMACIA CENTRAL', $found->getBusinessName());
        $this->assertEquals('ES', $found->getCountryCode());
        $this->assertEquals('es_1930_madrid', $found->getSourceDirectoryId());
        $this->assertSame(7, $found->getSourceLine());
        $this->assertEquals('1930-06-15', $found->getRecordDate()->format('Y-m-d'));
        $this->assertCount(1, $database->findByBusinessName('farmacia'));
        $this->assertCount(1, $database->search(['businessType' => 'FARMACIA']));
        $this->assertTrue($database->update($found));
        $database->disconnect();
    }
}
