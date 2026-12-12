<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Validation\InputValidator;
use PhoneDirectory\Exception\InvalidLanguageException;
use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Entity\PersonName;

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
    private const SUPPORTED_LANGUAGES = StreetRules::SUPPORTED_LANGUAGES;

    private LanguageDetector $languages;
    private BusinessTypeDetector $businessTypes;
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
    }

    /** @return list<ParsedEntry> */
    public function parseFile(string $filePath, ?string $language = null): array
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }

        // Two streaming passes (detect, then parse) instead of holding the whole file in memory.
        $language ??= $this->languages->detect(LineReader::read($filePath));

        return $this->parseLines(LineReader::read($filePath), $language);
    }

    /**
     * Parse a file and hand its entries over $batchSize at a time, without ever holding the whole file's
     * entries: memory stays flat however large the directory is (parseFile() keeps every entry, about 1.8 KB each).
     *
     * The file, the batch size and the language are checked when this is called, not when the first batch is read.
     * While the batches are read, getErrors() grows and getDetectedLanguage() is set; getEntries() stays empty,
     * because an entry that has been handed over is not kept.
     *
     * @return \Generator<int, list<ParsedEntry>> Batches of up to $batchSize entries, in file order
     * @throws \RuntimeException If the file does not exist
     * @throws \InvalidArgumentException If $batchSize is below 1 or the language is unsupported
     */
    public function parseFileInBatches(string $filePath, int $batchSize = 1000, ?string $language = null): \Generator
    {
        if ($batchSize < 1) {
            throw new \InvalidArgumentException("The batch size must be at least 1, not {$batchSize}");
        }
        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }

        $language ??= $this->languages->detect(LineReader::read($filePath));
        $this->assertSupported($language);

        return $this->batches(LineReader::read($filePath), $language, $batchSize);
    }

    /**
     * @param iterable<string> $lines
     * @return \Generator<int, list<ParsedEntry>>
     */
    private function batches(iterable $lines, string $language, int $batchSize): \Generator
    {
        $batch = [];
        foreach ($this->streamLines($lines, $language) as $entry) {
            $batch[] = $entry;
            if (count($batch) >= $batchSize) {
                yield $batch;
                $batch = [];
            }
        }

        if ($batch !== []) {
            yield $batch;
        }
    }

    /**
     * Parse phone directory content and extract entries
     *
     * @param string $content The raw directory content to parse
     * @param string|null $language Language code (es, en, fr, pt, de, it). Auto-detected if null.
     * @return list<ParsedEntry> Parsed entries, each with 'type' => 'natural'|'juridical' and its 'entity'
     * @throws \InvalidArgumentException If language is unsupported
     */
    public function parseContent(string $content, ?string $language = null): array
    {
        $language ??= $this->languages->detect([$content]);

        return $this->parseLines(explode("\n", $content), $language);
    }

    /**
     * @param iterable<string> $lines
     * @return list<ParsedEntry>
     */
    private function parseLines(iterable $lines, string $language): array
    {
        $this->assertSupported($language);

        $all = [];
        foreach ($this->streamLines($lines, $language) as $entry) {
            $all[] = $entry;
        }

        return $this->entries = $all;
    }

    private function assertSupported(string $language): void
    {
        if (!in_array($language, self::SUPPORTED_LANGUAGES, true)) {
            throw new InvalidLanguageException("Unsupported language: {$language}. Supported languages: " . implode(', ', self::SUPPORTED_LANGUAGES));
        }
    }

    /**
     * The entries finalizeEntry() has produced since the last call, handed over: this parser no longer keeps them.
     *
     * @return \Generator<int, ParsedEntry>
     */
    private function entriesSoFar(): \Generator
    {
        $taken = $this->entries;
        $this->entries = [];

        foreach ($taken as $entry) {
            yield $entry;
        }
    }

    /**
     * Reads the lines and yields each entry as soon as its record is complete.
     *
     * @param iterable<string> $lines
     * @return \Generator<int, ParsedEntry>
     */
    private function streamLines(iterable $lines, string $language): \Generator
    {
        $this->entries = [];
        $this->parseErrors = [];

        $this->assertSupported($language);

        $this->detectedLanguage = $language;
        $phoneRegex = PhonePattern::regexFor($language);

        $buffer = [];
        $bufferStart = 0;
        $lineNumber = 0;

        foreach ($lines as $line) {
            $lineNumber++;
            $trimmed = trim($line);

            if ($trimmed === '' || preg_match('/^(?:[-=_*]\s*){2,}$/', $trimmed)) {
                if (!empty($buffer)) {
                    $this->processBuffer($buffer, $bufferStart, $language, $phoneRegex);
                    $buffer = [];
                    yield from $this->entriesSoFar();
                }
                continue;
            }

            // Most historical directories print one full record per line rather than one field per
            // line; try that shape before falling back to the original multi-line block assumption.
            // Invalid UTF-8 would crash the splitter's /u regex; such lines fall through to the block
            // path, where finalizeEntry() reports the record as a parse error.
            $single = mb_check_encoding($trimmed, 'UTF-8') ? SingleLineEntrySplitter::split(
                $trimmed,
                // Only a street word, as PhoneDirectoryParser does: the number-first fallback alone would
                // turn "Restaurante 3 Hermanos" or "Apt 4 Building 7" into a record of their own.
                fn($street) => StreetRules::hasStreetWord($street, $language),
                PersonName::LANGUAGE_SURNAME_COUNT[$language] ?? 1,
                $language,
                in_array($language, StreetRules::NUMBER_LAST_LANGUAGES, true) ? fn($beforeNumber) => StreetRules::streetWordOffset($beforeNumber, $language) : null
            ) : null;
            if ($single !== null) {
                if (!empty($buffer)) {
                    $this->processBuffer($buffer, $bufferStart, $language, $phoneRegex);
                    $buffer = [];
                }
                $this->finalizeEntry(
                    ['name' => $single['name'], 'phone' => $single['phone'], 'street' => $single['street'], 'type' => $this->businessTypes->ofName($single['name'], $language)],
                    $lineNumber,
                    $language
                );
                yield from $this->entriesSoFar();
                continue;
            }

            if ($buffer === []) {
                $bufferStart = $lineNumber;
            }
            $buffer[] = $trimmed;
        }

        if (!empty($buffer)) {
            $this->processBuffer($buffer, $bufferStart, $language, $phoneRegex);
        }

        yield from $this->entriesSoFar();
    }

    /** @param list<string> $lines */
    private function processBuffer(array $lines, int $startLine, string $language, string $phoneRegex): void
    {
        $records = BlockReader::read($lines, fn($line) => LineFacts::of($line, $language, $phoneRegex));
        foreach ($records as $record) {
            // Only the name and the notes can say it is a business: "12 Bank Street" or "Calle del Banco 4"
            // say where someone lives, not what they are.
            $type = $record['name'] !== null ? $this->businessTypes->ofName($record['name'], $language) : null;
            foreach ($record['notes'] as $note) {
                $type ??= $this->businessTypes->extract($note, $language);
            }

            $this->finalizeEntry(
                ['name' => $record['name'], 'phone' => $record['phone'], 'street' => $record['street'], 'type' => $type],
                $startLine + $record['offset'],
                $language
            );
        }
    }

    /** @param RawEntry $data */
    private function finalizeEntry(array $data, int $startLine, string $language): void
    {
        if (!$this->validateEntry($data)) {
            $this->parseErrors[] = [
                'line' => $startLine,
                'reason' => 'Missing required fields',
                'language' => $language,
                'data' => $data,
            ];
            return;
        }

        // Rejected here so one badly-encoded line becomes a parse error instead of aborting a whole batch insert.
        if (!self::isValidUtf8($data)) {
            $this->parseErrors[] = [
                'line' => $startLine,
                'reason' => 'Invalid UTF-8 encoding',
                'language' => $language,
                'data' => $data,
            ];
            return;
        }

        try {
            $isJuridical = $this->isJuridicalEntity($data, $language);

            if ($isJuridical) {
                $entity = new JuridicalEntity(
                    businessName: $data['name'],
                    street: $data['street'],
                    businessType: $data['type'],
                    phoneNumber: $data['phone'],
                    countryCode: $this->countryCode,
                    sourceDirectoryId: $this->sourceDirectoryId,
                    sourceLine: $startLine
                );
                $this->entries[] = [
                    'type' => 'juridical',
                    'entity' => $entity,
                ];
            } else {
                $entry = new PhoneDirectoryEntry(
                    fullName: $data['name'],
                    countryCode: $this->countryCode,
                    street: $data['street'],
                    phoneNumber: $data['phone'],
                    sourceDirectoryId: $this->sourceDirectoryId,
                    language: $language,
                    sourceLine: $startLine
                );
                $this->entries[] = [
                    'type' => 'natural',
                    'entity' => $entry,
                ];
            }
        } catch (\Throwable $e) {
            $this->parseErrors[] = [
                'line' => $startLine,
                'reason' => $e->getMessage(),
                'language' => $language,
                'data' => $data,
            ];
        }
    }

    /** @param RawEntry $data */
    private function isJuridicalEntity(array $data, string $language): bool
    {
        if (!empty($data['type'])) {
            return true;
        }

        return $this->businessTypes->ofName($data['name'] ?? '', $language) !== null;
    }

    /** @param array<string, string|null> $data */
    private static function isValidUtf8(array $data): bool
    {
        foreach ($data as $value) {
            if (is_string($value) && !mb_check_encoding($value, 'UTF-8')) {
                return false;
            }
        }

        return true;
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
