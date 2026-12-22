<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Privacy;

/** Builds the entries the Privacy tests filter. */
abstract class PrivacyCase extends TestCase
{
    protected static function entry(?string $directory, string $name = 'GARCÍA, José'): PhoneDirectoryEntry
    {
        return new PhoneDirectoryEntry(
            fullName: $name,
            countryCode: 'ES',
            street: 'Calle Mayor 12',
            phoneNumber: '555-123-4567',
            sourceDirectoryId: $directory
        );
    }
}
