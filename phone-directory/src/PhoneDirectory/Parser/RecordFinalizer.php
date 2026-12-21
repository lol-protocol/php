<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Turns one raw record (name, phone, street, type) into a natural person or a business, or into the
 * parse error that says why it cannot be one. It does not keep state: the parser collects what it returns.
 *
 * @phpstan-import-type RawEntry from MultiLanguagePhoneDirectoryParser
 * @phpstan-import-type ParseError from MultiLanguagePhoneDirectoryParser
 * @phpstan-import-type ParsedEntry from MultiLanguagePhoneDirectoryParser
 */
final class RecordFinalizer
{
    public function __construct(
        private readonly string $countryCode,
        private readonly ?string $sourceDirectoryId,
        private readonly BusinessTypeDetector $businessTypes
    ) {
    }

    /**
     * The minimum a record needs: a name with a letter (text that is not UTF-8 is left for the encoding check
     * that follows) and a street. Strict comparisons: empty("0") is true in PHP, which made the ports (they take
     * "0") disagree.
     *
     * @param array<string, string|null> $data
     */
    public static function hasRequiredFields(array $data): bool
    {
        $name = trim((string) ($data['name'] ?? ''));

        return $name !== '' && (preg_match('/\p{L}/u', $name) === 1 || !mb_check_encoding($name, 'UTF-8'))
            && trim((string) ($data['street'] ?? '')) !== '';
    }

    /**
     * @param RawEntry $data
     * @return array{entry: ParsedEntry}|array{error: ParseError}
     */
    public function finalize(array $data, int $line, string $language): array
    {
        // hasRequiredFields() ya rechaza el null; las dos comparaciones le dicen a PHPStan que name y street son texto.
        if (!self::hasRequiredFields($data) || $data['name'] === null || $data['street'] === null) {
            return ['error' => self::error($data, $line, $language, 'Missing required fields')];
        }

        // Rejected here so one badly-encoded line becomes a parse error instead of aborting a whole batch insert.
        if (!self::isValidUtf8($data)) {
            return ['error' => self::error($data, $line, $language, 'Invalid UTF-8 encoding')];
        }

        try {
            return ['entry' => $this->isJuridical($data, $language) ? $this->business($data, $line) : $this->person($data, $line, $language)];
        } catch (\Throwable $e) {
            return ['error' => self::error($data, $line, $language, $e->getMessage())];
        }
    }

    /**
     * @param array{name: string, phone: string|null, street: string, type: string|null} $data
     * @return array{type: 'juridical', entity: JuridicalEntity}
     */
    private function business(array $data, int $line): array
    {
        return ['type' => 'juridical', 'entity' => new JuridicalEntity(
            businessName: $data['name'],
            street: $data['street'],
            businessType: $data['type'],
            phoneNumber: $data['phone'],
            countryCode: $this->countryCode,
            sourceDirectoryId: $this->sourceDirectoryId,
            sourceLine: $line
        )];
    }

    /**
     * @param array{name: string, phone: string|null, street: string, type: string|null} $data
     * @return array{type: 'natural', entity: PhoneDirectoryEntry}
     */
    private function person(array $data, int $line, string $language): array
    {
        return ['type' => 'natural', 'entity' => new PhoneDirectoryEntry(
            fullName: $data['name'],
            countryCode: $this->countryCode,
            street: $data['street'],
            phoneNumber: $data['phone'],
            sourceDirectoryId: $this->sourceDirectoryId,
            language: $language,
            sourceLine: $line
        )];
    }

    /** @param RawEntry $data */
    private function isJuridical(array $data, string $language): bool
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

    /**
     * @param RawEntry $data
     * @return ParseError
     */
    private static function error(array $data, int $line, string $language, string $reason): array
    {
        return ['line' => $line, 'reason' => $reason, 'language' => $language, 'data' => $data];
    }
}
