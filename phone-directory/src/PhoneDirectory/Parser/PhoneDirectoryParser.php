<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Validation\InputValidator;

/**
 * @phpstan-type RawEntry array{name: string|null, phone: string|null, street: string|null}
 * @phpstan-type ParseError array{line: int, reason: string, data: RawEntry}
 */
class PhoneDirectoryParser
{
    use InputValidator;
    use ParserSource;
    /** @use BatchedEntries<PhoneDirectoryEntry> */
    use BatchedEntries;
    /** @use ParseResults<PhoneDirectoryEntry, ParseError> */
    use ParseResults;
    use SingleLanguageParsing;
    use SingleLanguageStreaming;

    public function __construct(string $countryCode = 'US', ?string $sourceDirectoryId = null)
    {
        $this->validateCountryCode($countryCode);

        $this->countryCode = strtoupper($countryCode);
        $this->sourceDirectoryId = $sourceDirectoryId;
    }

    /**
     * $afterName: the record's name has been read, so a dwelling line ("Apt 4 Building 7") also counts.
     *
     * @deprecated since 2026-11: BlockReader reads the street from LineFacts, which asks StreetRules directly.
     *             Kept, not deleted, by the repository's rule on unused code (CLAUDE.md).
     */
    // @phpstan-ignore method.unused
    private function extractStreet(string $line, bool $afterName = false): ?string
    {
        return StreetRules::strong($line, 'en') ?? ($afterName ? StreetRules::afterName($line, 'en') : null);
    }
}
