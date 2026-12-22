<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\RecordLinker;

/** Builds the entries the RecordLinker tests link. */
abstract class RecordLinkerCase extends TestCase
{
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
