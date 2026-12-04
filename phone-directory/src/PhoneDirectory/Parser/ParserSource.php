<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\PhoneDirectoryCatalog;

/**
 * Lo que comparten los dos parsers: el país y el directorio de origen, la fábrica desde el catálogo y
 * la comprobación mínima de una entrada. Cada parser conserva su constructor (validan distinto).
 */
trait ParserSource
{
    private string $countryCode;
    private ?string $sourceDirectoryId;

    public static function forCatalogDirectory(string $directoryId, ?PhoneDirectoryCatalog $catalog = null): self
    {
        $directory = ($catalog ?? new PhoneDirectoryCatalog())->get($directoryId);
        if ($directory === null) {
            throw new \InvalidArgumentException("Unknown catalog directory: {$directoryId}");
        }

        return new self($directory['country'], $directoryId);
    }

    public function getCountryCode(): string
    {
        return $this->countryCode;
    }

    public function getSourceDirectoryId(): ?string
    {
        return $this->sourceDirectoryId;
    }

    /** @param array<string, string|null> $data */
    private function validateEntry(array $data): bool
    {
        // Strict comparisons: empty("0") is true in PHP, which made the ports (they take "0") disagree. A name
        // needs a letter; text that is not UTF-8 is left for the encoding check that follows.
        $name = trim((string) ($data['name'] ?? ''));

        return $name !== '' && (preg_match('/\p{L}/u', $name) === 1 || !mb_check_encoding($name, 'UTF-8'))
            && trim((string) ($data['street'] ?? '')) !== '';
    }
}
