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
        return RecordFinalizer::hasRequiredFields($data);
    }
}
