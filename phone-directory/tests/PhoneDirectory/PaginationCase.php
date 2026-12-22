<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** Builds the directories and people the pagination tests page through, limit and offset on every finder, on every engine CrossDatabaseCase runs on. */
abstract class PaginationCase extends TestCase
{
    protected const DIRECTORIES = ['es_1930_madrid', 'es_1975_national', 'custom_1920_pueblo', 'custom_1990_pueblo'];

    protected static function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-10-20');
    }

    protected static function reset(string $dsn, ?string $user, ?string $password): void
    {
        $pdo = new \PDO($dsn, $user, $password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('DROP TABLE IF EXISTS phone_directory');
        $pdo->exec('DROP TABLE IF EXISTS juridical_entities');
    }

    /** @return array{PhoneDirectoryPDODatabase, PhoneDirectoryPDODatabase} [visitor, owner]: 40 people, 10 per directory */
    protected function people(string $dsn, ?string $user, ?string $password): array
    {
        self::reset($dsn, $user, $password);
        $owner = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $owner->createTable();

        for ($i = 1; $i <= 40; $i++) {
            $owner->insert(new PhoneDirectoryEntry(
                fullName: sprintf('GARCÍA, Juan %02d', $i),
                countryCode: 'ES',
                street: 'Calle Mayor ' . $i,
                phoneNumber: sprintf('555-%04d', $i),
                sourceDirectoryId: self::DIRECTORIES[$i % 4],
                language: 'es'
            ));
        }

        return [new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forVisitors(self::today())), $owner];
    }

    /**
     * Reads every page of $size with $page and checks them against the whole result: the same rows in the same order,
     * no page short except the last, and nothing past the end.
     *
     * @param callable(?int, int): array<int, object> $page
     * @return list<string> the whole result, as names
     */
    protected function assertPagesAddUpTo(callable $page, int $size): array
    {
        $name = fn(object $e) => $e instanceof PhoneDirectoryEntry ? $e->getRawName() : $e->getBusinessName();
        $whole = array_map($name, $page(null, 0));
        $this->assertNotEmpty($whole);

        $paged = [];
        for ($offset = 0; ; $offset += $size) {
            $rows = array_map($name, $page($size, $offset));
            $paged = [...$paged, ...$rows];
            if (count($rows) < $size) {
                break;
            }
            $this->assertLessThan(1000, $offset, 'the pages never end');
        }

        $this->assertSame($whole, $paged);
        $this->assertSame([], $page($size, count($whole)), 'past the end');
        $this->assertSame(array_slice($whole, 3), array_map($name, $page(null, 3)), 'an offset with no limit');

        return $whole;
    }
}
