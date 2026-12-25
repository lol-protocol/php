<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Validation\InputValidator;

/**
 * Mapping between a JuridicalEntity and its row and SQL parameters, for JuridicalEntityPDODatabase.
 *
 * @phpstan-import-type Row from EntityPDODatabase
 * @phpstan-import-type SqlParams from EntityPDODatabase
 */
trait BusinessRows
{
    use InputValidator;

    /** @param Row $row */
    protected function rowToEntity(array $row): JuridicalEntity
    {
        $entity = new JuridicalEntity(
            businessName: RowValues::string($row, 'business_name'),
            street: RowValues::string($row, 'street'),
            legalName: RowValues::nullableString($row, 'legal_name'),
            businessType: RowValues::nullableString($row, 'business_type'),
            phoneNumber: RowValues::nullableString($row, 'phone_number'),
            id: RowValues::int($row, 'id'),
            recordDate: RowValues::dateTime($row, 'record_date'),
            countryCode: RowValues::string($row, 'country_code', $this->getDefaultCountryCode()),
            sourceDirectoryId: RowValues::nullableString($row, 'source_directory_id'),
            sourceLine: RowValues::nullableInt($row, 'source_line')
        );

        return isset($row['publishable_evidence']) ? $entity->withPublishable(true) : $entity;
    }

    /**
     * Refuses a business with no name or no street. Checked when saving, not in the entity: rows stored before this
     * rule must still be readable.
     *
     * @return SqlParams
     * @throws \InvalidArgumentException If the name or the street is empty
     */
    private function businessParams(JuridicalEntity $entity): array
    {
        $this->validateNotEmpty($entity->getBusinessName(), 'Business name');
        $this->validateNotEmpty($entity->getStreet(), 'Street');

        return [
            ':businessName' => $entity->getBusinessName(),
            ':legalName' => $entity->getLegalName(),
            ':street' => $entity->getStreet(),
            ':phoneNumber' => $entity->getPhoneNumber(),
            ':businessType' => $entity->getBusinessType(),
            ':countryCode' => $entity->getCountryCode(),
            ':sourceDirectoryId' => $entity->getSourceDirectoryId(),
            ':sourceLine' => $entity->getSourceLine(),
        ] + $this->foldedSearchParams($entity);
    }

    /** @return SqlParams */
    private function foldedSearchParams(JuridicalEntity $entity): array
    {
        return [
            ':businessNameFolded' => $this->fold($entity->getBusinessName()),
            ':streetFolded' => $this->fold($entity->getStreet()),
        ];
    }
}
