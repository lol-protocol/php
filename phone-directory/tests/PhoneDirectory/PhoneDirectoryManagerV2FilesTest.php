<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/** Importing files, in batches too. */
class PhoneDirectoryManagerV2FilesTest extends PhoneDirectoryManagerV2Case
{
    public function testProcessFile(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'phone_');
        $content = <<<TXT
        ANDERSON, John
        123 Main Street
        555-123-4567

        BAKER, Sarah
        456 Oak Avenue
        555-234-5678

        GARCIA, María
        789 Maple Road
        TXT;

        file_put_contents($tempFile, $content);

        try {
            $result = $this->owner->processFile($tempFile);
        } finally {
            unlink($tempFile);
        }

        $this->assertSame(3, $result['totalParsed']);
        $this->assertGreaterThan(0, $result['totalInserted']);
        $this->assertSame($result['naturalInserted'] + $result['juridicalInserted'], $result['totalInserted']);
        $this->assertSame($result['naturalInserted'], $this->owner->getTotalNaturalPeopleCount());
    }

    public function testProcessFileStoresALargeFileInBatches(): void
    {
        $records = [];
        for ($i = 1; $i <= 25; $i++) {
            $records[] = $i % 5 === 0
                ? "Central Pharmacy {$i}\n{$i} Main Street\n555-123-" . sprintf('%04d', $i)
                : "PERSON{$i}, John\n{$i} Main Street\n555-123-" . sprintf('%04d', $i);
        }
        $tempFile = tempnam(sys_get_temp_dir(), 'phone_batches_');
        file_put_contents($tempFile, implode("\n\n", $records));

        try {
            $result = $this->owner->processFile($tempFile, 'en', false, 4);
        } finally {
            unlink($tempFile);
        }

        $this->assertSame(25, $result['totalParsed']);
        $this->assertSame(20, $result['naturalPeople']);
        $this->assertSame(5, $result['juridicalEntities']);
        $this->assertSame(20, $result['naturalInserted']);
        $this->assertSame(5, $result['juridicalInserted']);
        $this->assertSame(25, $result['totalInserted']);
        $this->assertSame(20, $this->owner->getTotalNaturalPeopleCount());
        $this->assertSame('en', $result['language']);
    }

    public function testTheFindersPassLimitAndOffsetOn(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->owner->addNaturalPerson(new PhoneDirectoryEntry(sprintf('SMITH, John %d', $i), 'US', $i . ' Main Street'));
            $this->owner->addJuridicalEntity(new JuridicalEntity(businessName: "Acme {$i}", street: "{$i} Main Street", businessType: 'corp'));
        }

        $this->assertCount(2, $this->owner->findNaturalPeopleByName('smith', 2));
        $this->assertCount(2, $this->owner->findNaturalPeopleByName('smith', 4, 4));
        $this->assertCount(3, $this->owner->getAllNaturalPeople(3));
        $this->assertCount(2, $this->owner->getAllJuridicalEntities(2, 4));
        $this->assertCount(2, $this->owner->findJuridicalEntitiesByType('corp', 2, 1));
        $this->assertCount(3, $this->owner->searchNaturalPeople(['street' => 'main'], 3));
        $this->assertCount(2, $this->owner->searchJuridicalEntities(['businessName' => 'acme'], 5, 4));
    }

    public function testProcessFileOfAnEmptyFileStoresNothing(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'phone_batches_');

        try {
            $result = $this->owner->processFile($tempFile, 'es');
        } finally {
            unlink($tempFile);
        }

        $this->assertSame(0, $result['totalParsed']);
        $this->assertSame(0, $result['totalInserted']);
        $this->assertSame('es', $result['language']);
    }
}
