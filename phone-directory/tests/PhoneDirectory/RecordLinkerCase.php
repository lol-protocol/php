<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Privacy;
use PhoneDirectory\RecordLink;
use PhoneDirectory\RecordLinker;

/** Builds the entries the RecordLinker tests link. */
abstract class RecordLinkerCase extends TestCase
{
    /**
     * The links the owner of the database gets among $entries, with the default minimum score.
     *
     * @param list<PhoneDirectoryEntry> $entries
     * @return list<RecordLink>
     */
    protected static function linked(array $entries): array
    {
        return (new RecordLinker(privacy: Privacy::forOwner()))->link($entries);
    }

    protected function entry(string $name, string $street, string $directory, ?string $phone = null, string $country = 'US'): PhoneDirectoryEntry
    {
        return new PhoneDirectoryEntry(
            fullName: $name,
            countryCode: $country,
            street: $street,
            phoneNumber: $phone,
            sourceDirectoryId: $directory
        );
    }
}
