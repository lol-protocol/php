<?php

namespace PhoneDirectory\Parser;

/** Un método privado de PhoneDirectoryParser. */
trait RetiradoDePhoneDirectoryParser
{
    /**
     * $afterName: the record's name has been read, so a dwelling line ("Apt 4 Building 7") also counts.
     *
     * @deprecated since 2026-11: BlockReader reads the street from LineFacts, which asks StreetRules directly.
     *             Kept, not deleted, by the repository's rule on unused code (CLAUDE.md).
     */
    private function extractStreet(string $line, bool $afterName = false): ?string
    {
        return StreetRules::strong($line, 'en') ?? ($afterName ? StreetRules::afterName($line, 'en') : null);
    }
}
