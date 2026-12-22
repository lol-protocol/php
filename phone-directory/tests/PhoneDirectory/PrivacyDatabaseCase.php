<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** What a reader gets out of the database, on every engine CrossDatabaseCase runs on. Today is 2026-10-20, so the limit is 1933: the 1930 Madrid directory may be shown, the 1975 one may not. */
abstract class PrivacyDatabaseCase extends TestCase
{
    protected const OLD = 'es_1930_madrid';

    protected const RECENT = 'es_1975_national';

    protected static function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-10-20');
    }

    /** @return array{PhoneDirectoryPDODatabase, PhoneDirectoryPDODatabase, array<string, int>} [visitor, owner, ids] */
    protected function loaded(string $dsn, ?string $user, ?string $password): array
    {
        $pdo = new \PDO($dsn, $user, $password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('DROP TABLE IF EXISTS phone_directory');
        $pdo->exec('DROP TABLE IF EXISTS juridical_entities');

        $owner = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $owner->createTable();

        $ids = [];
        // The recent entry goes in first, so a lookup that takes "the first row" for a number finds the hidden one.
        $rows = [
            'recent' => ['GARCÍA RUIZ, José', 'Calle Mayor 12', '555-0001', self::RECENT],
            'old' => ['GARCÍA LÓPEZ, José', 'Calle Mayor 12', '555-0001', self::OLD],
            'recentOnly' => ['MARTÍN SOTO, Ana', 'Calle Luna 3', '555-0002', self::RECENT],
            'noSource' => ['PÉREZ, Luis', 'Calle Sol 5', '555-0003', null],
        ];
        foreach ($rows as $key => [$name, $street, $phone, $directory]) {
            $ids[$key] = $owner->insert(new PhoneDirectoryEntry(
                fullName: $name,
                countryCode: 'ES',
                street: $street,
                phoneNumber: $phone,
                sourceDirectoryId: $directory,
                language: 'es'
            ));
        }

        $visitor = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forVisitors(self::today()));

        return [$visitor, $owner, $ids];
    }

    /** @param list<PhoneDirectoryEntry> $entries */
    protected static function names(array $entries): array
    {
        return array_map(static fn(PhoneDirectoryEntry $e): string => $e->getRawName(), $entries);
    }
}
