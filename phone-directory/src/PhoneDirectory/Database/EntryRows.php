<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\LinkText;
use PhoneDirectory\PhoneKey;
use PhoneDirectory\SurnameKeys;

/**
 * Mapping between a PhoneDirectoryEntry and its row and SQL parameters, for PhoneDirectoryPDODatabase.
 *
 * @phpstan-import-type Row from EntityPDODatabase
 * @phpstan-import-type SqlParams from EntityPDODatabase
 */
trait EntryRows
{
    /** @return SqlParams */
    private function entryParams(PhoneDirectoryEntry $entry): array
    {
        return [
            ':fullName' => $entry->getFullName(),
            ':rawName' => $entry->getRawName(),
            ':language' => $entry->getLanguage(),
            ':countryCode' => $entry->getCountryCode(),
            ':zone' => $entry->getZone(),
            ':city' => $entry->getCity(),
            ':street' => $entry->getStreet(),
            ':phoneNumber' => $entry->getPhoneNumber(),
            ':sourceDirectoryId' => $entry->getSourceDirectoryId(),
            ':sourceLine' => $entry->getSourceLine(),
        ] + $this->surnameKeyParams($entry) + $this->foldedSearchParams($entry);
    }

    /** @return SqlParams */
    private function surnameKeyParams(PhoneDirectoryEntry $entry): array
    {
        $root = $entry->getPersonName()->getSurnameRoot();

        return [
            ':surnameSoundex' => SurnameKeys::soundex($root),
            ':surnamePhonetic' => SurnameKeys::languageKey($root, $entry->getLanguage()),
        ];
    }

    /** @return SqlParams */
    private function foldedSearchParams(PhoneDirectoryEntry $entry): array
    {
        return [
            ':fullNameFolded' => $this->fold($entry->getFullName()),
            ':streetFolded' => $this->fold($entry->getStreet()),
            ':streetKey' => LinkText::streetKey($entry->getStreet()),
            ':phoneKey' => PhoneKey::of($entry->getPhoneNumber()),
        ];
    }

    /** @param Row $row */
    protected function rowToEntity(array $row): PhoneDirectoryEntry
    {
        $entry = new PhoneDirectoryEntry(
            fullName: RowValues::nullableString($row, 'raw_name') ?? RowValues::string($row, 'full_name'),
            countryCode: RowValues::string($row, 'country_code', $this->getDefaultCountryCode()),
            street: RowValues::string($row, 'street'),
            phoneNumber: RowValues::nullableString($row, 'phone_number'),
            zone: RowValues::nullableString($row, 'zone'),
            city: RowValues::nullableString($row, 'city'),
            id: RowValues::int($row, 'id'),
            recordDate: RowValues::dateTime($row, 'record_date'),
            sourceDirectoryId: RowValues::nullableString($row, 'source_directory_id'),
            language: RowValues::nullableString($row, 'language'),
            sourceLine: RowValues::nullableInt($row, 'source_line')
        );

        $deceasedYear = RowValues::nullableInt($row, 'deceased_year');

        return $deceasedYear !== null ? $entry->withDeceasedYear($deceasedYear) : $entry;
    }
}
