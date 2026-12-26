<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Privacy;
use PhoneDirectory\PhoneDirectoryCatalog;

/**
 * With random data (a few fixed seeds), nothing a visitor can read comes out as an entry that may be a living
 * person, whichever finder asks: the rule holds for every way in, not only for the ones the other tests name.
 */
class PrivacyInvariantTest extends TestCase
{
    private string $file;

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    /** @return array<string, array{int}> */
    public static function seeds(): array
    {
        return ['seed 1' => [1], 'seed 2' => [2], 'seed 3' => [3]];
    }

    #[DataProvider('seeds')]
    public function testAVisitorNeverGetsAnEntryThatMayBeAlive(int $seed): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'priv_') . '.sqlite';
        $dsn = "sqlite:{$this->file}";
        $visitorRules = Privacy::forVisitors(new \DateTimeImmutable('2026-12-26'));
        $this->fill($dsn, $seed);
        $people = new PhoneDirectoryPDODatabase($dsn, null, null, $visitorRules);
        $businesses = new JuridicalEntityPDODatabase($dsn, null, null, $visitorRules);

        $read = [$people->getAll(), $businesses->getAll()];
        foreach (['smith', 'garcía', 'a', '%'] as $text) {
            array_push($read, $people->findByName($text), $people->findByStreet($text), $people->findBySurnameSound($text));
            array_push($read, $businesses->findByBusinessName($text), $businesses->findByStreet($text), $businesses->findByBusinessType($text));
        }
        foreach (['555-0100', '555-0101'] as $phone) {
            $read[] = array_filter([$people->findByPhone($phone), $businesses->findByPhone($phone)]);
        }
        for ($id = 1; $id <= 130; $id++) {
            $read[] = array_filter([$people->findById($id), $businesses->findById($id)]);
        }

        $this->assertNotSame([], $read[0], 'the data has to give the visitor something to read');
        foreach ($read as $list) {
            foreach ($list as $entry) {
                $this->assertFalse($entry instanceof PhoneDirectoryEntry ? $visitorRules->mayBeAlive($entry) : $visitorRules->mayNameALivingPerson($entry));
            }
        }
        $this->assertSame(count($people->getAll()), $people->count());
    }

    private function fill(string $dsn, int $seed): void
    {
        mt_srand($seed);
        $directories = [...array_keys((new PhoneDirectoryCatalog())->getAll()), null, 'unknown-directory'];
        $owner = new PhoneDirectoryPDODatabase($dsn, null, null, Privacy::forOwner());
        $owner->createTable();
        $ownerBusinesses = new JuridicalEntityPDODatabase($dsn, null, null, Privacy::forOwner());
        $ownerBusinesses->createTable();
        $names = ['SMITH, John', 'GARCÍA LÓPEZ, José', 'JONES, Ann', 'MÜLLER, Hans'];
        $phones = [null, '555-0100', '555-0101'];
        for ($i = 0; $i < 90; $i++) {
            $id = $owner->insert(new PhoneDirectoryEntry($names[array_rand($names)], 'US', '1 Oak St', $phones[array_rand($phones)], sourceDirectoryId: $directories[array_rand($directories)]));
            if (mt_rand(0, 5) === 0) {
                $owner->markDeceased($id, mt_rand(1976, 2000), 'obituary');
            }
        }
        foreach (['Farmacia ÁGUILA', 'John Smith Plumbing', 'María García e Hijos'] as $business) {
            $ownerBusinesses->insert(new JuridicalEntity($business, '2 Elm Lane', phoneNumber: $phones[array_rand($phones)], sourceDirectoryId: $directories[array_rand($directories)]));
        }
    }
}
