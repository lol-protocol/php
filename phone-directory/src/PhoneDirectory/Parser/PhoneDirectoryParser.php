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
}
