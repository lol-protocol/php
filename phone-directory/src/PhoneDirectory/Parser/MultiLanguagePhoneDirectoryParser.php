<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Validation\InputValidator;

/**
 * @phpstan-type RawEntry array{name: string|null, phone: string|null, street: string|null, type: string|null}
 * @phpstan-type ParseError array{line: int, reason: string, language: string, data: RawEntry}
 * @phpstan-type NaturalEntry array{type: 'natural', entity: PhoneDirectoryEntry}
 * @phpstan-type JuridicalEntry array{type: 'juridical', entity: JuridicalEntity}
 * @phpstan-type ParsedEntry NaturalEntry|JuridicalEntry
 */
class MultiLanguagePhoneDirectoryParser
{
    use InputValidator;
    use ParserSource;
    use BatchedEntries;
    use MultiLanguageParsing;
    use MultiLanguageStreaming;

    private const SUPPORTED_LANGUAGES = StreetRules::SUPPORTED_LANGUAGES;

    private LanguageDetector $languages;
    private BusinessTypeDetector $businessTypes;
    private RecordFinalizer $records;
    private string $detectedLanguage = 'en';
    /** @var list<ParsedEntry> */
    private array $entries = [];
    /** @var list<ParseError> */
    private array $parseErrors = [];

    /**
     * @param string $countryCode Two-letter ISO 3166-1 alpha-2 country code
     * @param string|null $sourceDirectoryId Identifier for the source directory
     * @throws \InvalidArgumentException If country code is invalid
     */
    public function __construct(string $countryCode = 'US', ?string $sourceDirectoryId = null)
    {
        $this->validateCountryCode($countryCode);
        $this->validateOptionalNotEmpty($sourceDirectoryId, 'Source directory ID');

        $this->countryCode = strtoupper($countryCode);
        $this->sourceDirectoryId = $sourceDirectoryId;
        $this->languages = new LanguageDetector();
        $this->businessTypes = new BusinessTypeDetector();
        $this->records = new RecordFinalizer($this->countryCode, $this->sourceDirectoryId, $this->businessTypes);
    }

    /** @return list<ParsedEntry> */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /** @return list<ParseError> */
    public function getErrors(): array
    {
        return $this->parseErrors;
    }

    public function getDetectedLanguage(): string
    {
        return $this->detectedLanguage;
    }

    /** @return array<int, NaturalEntry> Keys are the entries' original positions, so it is not a list */
    public function getNaturalPeople(): array
    {
        return array_filter($this->entries, fn($item) => $item['type'] === 'natural');
    }

    /** @return array<int, JuridicalEntry> Keys are the entries' original positions, so it is not a list */
    public function getJuridicalEntities(): array
    {
        return array_filter($this->entries, fn($item) => $item['type'] === 'juridical');
    }

    public function reset(): void
    {
        $this->entries = [];
        $this->parseErrors = [];
        $this->detectedLanguage = 'en';
    }
}
