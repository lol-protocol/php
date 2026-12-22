<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Validation\InputValidator;

/**
 * @phpstan-type RawEntry array{name: string|null, phone: string|null, street: string|null}
 * @phpstan-type ParseError array{line: int, reason: string, data: RawEntry}
 * @phpstan-type Patterns array{line_separator: string, phone_pattern: string}
 */
class PhoneDirectoryParser
{
    use InputValidator;
    use ParserSource;
    use BatchedEntries;
    use SingleLanguageParsing;
    use SingleLanguageStreaming;

    /** @var list<PhoneDirectoryEntry> */
    private array $entries = [];
    /** @var list<ParseError> */
    private array $parseErrors = [];
    /** @var list<PhoneDirectoryEntry> Entries finalizeEntry() has produced and the reader has not taken yet */
    private array $pending = [];
    /** @var Patterns|null */
    private ?array $patterns = null;

    public function __construct(string $countryCode = 'US', ?string $sourceDirectoryId = null)
    {
        $this->validateCountryCode($countryCode);

        $this->countryCode = strtoupper($countryCode);
        $this->sourceDirectoryId = $sourceDirectoryId;
    }

    /** @return Patterns */
    private function getPatterns(): array
    {
        if ($this->patterns !== null) {
            return $this->patterns;
        }

        $this->patterns = [
            'line_separator' => '/^(?:[-=_*]\s*){2,}$/',
            'phone_pattern' => PhonePattern::getValidatedRegex(),
        ];

        return $this->patterns;
    }

    /** @return list<PhoneDirectoryEntry> */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /** @return list<ParseError> */
    public function getErrors(): array
    {
        return $this->parseErrors;
    }

    public function getEntriesCount(): int
    {
        return count($this->entries);
    }

    public function getErrorsCount(): int
    {
        return count($this->parseErrors);
    }

    public function reset(): void
    {
        $this->pending = [];
        $this->entries = [];
        $this->parseErrors = [];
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
