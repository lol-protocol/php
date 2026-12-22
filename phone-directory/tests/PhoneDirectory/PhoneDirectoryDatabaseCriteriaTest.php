<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/** Search by criteria: unknown criteria, empty values, literal wildcards. */
class PhoneDirectoryDatabaseCriteriaTest extends PhoneDirectoryDatabaseCase
{
    public function testSearchByCriteria(): void
    {
        $entry1 = new PhoneDirectoryEntry('HARRIS, Christine', 'US', '456 Laurel Avenue', '555-890-1234');
        $entry2 = new PhoneDirectoryEntry('MARTIN, Michael', 'US', '789 Magnolia Avenue', '555-901-2345');
        $entry3 = new PhoneDirectoryEntry('THOMAS, Richard', 'US', '567 Locust Boulevard');

        $this->database->insert($entry1);
        $this->database->insert($entry2);
        $this->database->insert($entry3);

        $results = $this->database->search(['name' => 'HARRIS']);
        $this->assertCount(1, $results);

        $results = $this->database->search(['street' => 'Avenue']);
        $this->assertCount(2, $results);

        $results = $this->database->search(['phone' => '555-901-2345']);
        $this->assertCount(1, $results);
    }

    public function testSearchRejectsCriteriaItDoesNotKnow(): void
    {
        $this->database->insert(new PhoneDirectoryEntry('HARRIS, Christine', 'US', '456 Laurel Avenue'));

        // A typo, or the key of the juridical database, used to be ignored: nothing was filtered and
        // search() returned every row.
        foreach (['nmae', 'businessName'] as $key) {
            try {
                $this->database->search([$key => 'Harris']);
                $this->fail("search() accepted the unknown criterion '{$key}'");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($key, $e->getMessage());
                $this->assertStringContainsString('name, street, phone', $e->getMessage());
            }
        }
    }

    public function testSearchTreatsEmptyValuesAsNoCriterionButZeroAsAValue(): void
    {
        $this->database->insert(new PhoneDirectoryEntry('HARRIS, Christine', 'US', '456 Laurel Avenue', '555-890-1234'));
        $this->database->insert(new PhoneDirectoryEntry('MARTIN, Michael', 'US', '789 Magnolia Avenue', '0'));

        $this->assertCount(2, $this->database->search(['name' => '']));
        $this->assertCount(2, $this->database->search(['name' => null]));

        // empty('0') is true in PHP: a criterion of '0' used to be dropped and matched everything.
        $found = $this->database->search(['phone' => '0']);
        $this->assertCount(1, $found);
        $this->assertSame('MARTIN, Michael', $found[0]->getRawName());
    }

    public function testSearchTreatsWildcardCharactersLiterally(): void
    {
        $this->database->insert(new PhoneDirectoryEntry('SMITH, John', 'US', '1 Oak Avenue'));
        $this->database->insert(new PhoneDirectoryEntry('JONES, Ann', 'US', '2 Oak_Avenue'));

        $this->assertCount(0, $this->database->findByName('%'));
        $this->assertCount(0, $this->database->findByName('_'));
        $this->assertCount(1, $this->database->findByStreet('Oak_Avenue'));
        $this->assertCount(1, $this->database->search(['street' => 'Oak_Avenue']));
        $this->assertCount(2, $this->database->findByStreet('Oak'));
    }
}
