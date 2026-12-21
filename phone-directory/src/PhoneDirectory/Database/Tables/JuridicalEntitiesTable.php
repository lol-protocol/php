<?php

namespace PhoneDirectory\Database\Tables;

/** La tabla de empresas (juridical_entities): su nombre, sus columnas y el SQL que no cambia. Sin lógica. */
final class JuridicalEntitiesTable
{
    public const NAME = 'juridical_entities';

    public const BASE_COLUMNS = [
        'id' => ['id'],
        'business_name' => ['string', 'NOT NULL'],
        'legal_name' => ['text'],
        'street' => ['string', 'NOT NULL'],
        'phone_number' => ['string'],
        'business_type' => ['string'],
        'record_date' => ['datetime', 'DEFAULT CURRENT_TIMESTAMP'],
        'created_at' => ['datetime', 'DEFAULT CURRENT_TIMESTAMP'],
        'updated_at' => ['datetime', 'DEFAULT CURRENT_TIMESTAMP'],
    ];

    public const ADDED_COLUMNS = [
        'country_code' => ['country', "NOT NULL DEFAULT 'US'"],
        'source_directory_id' => ['string'],
        'source_line' => ['int'],
        'business_name_folded' => ['string'],
        'street_folded' => ['string'],
        // Where the owner checked that a business whose name holds a given name is not a person's: not null = publishable.
        'publishable_evidence' => ['text'],
    ];

    public const INDEXED_COLUMNS = [
        'business_name', 'street', 'phone_number', 'business_type', 'country_code', 'source_directory_id',
        'business_name_folded', 'street_folded',
    ];

    public const BACKFILL_SELECT = 'SELECT id, business_name, street FROM juridical_entities WHERE business_name_folded IS NULL';

    public const BACKFILL_UPDATE = 'UPDATE juridical_entities SET business_name_folded = :businessNameFolded, street_folded = :streetFolded WHERE id = :id';

    public const INSERT = <<<'SQL'
        INSERT INTO juridical_entities (business_name, legal_name, street, phone_number, business_type, country_code,
            source_directory_id, source_line, business_name_folded, street_folded, record_date)
        VALUES (:businessName, :legalName, :street, :phoneNumber, :businessType, :countryCode,
            :sourceDirectoryId, :sourceLine, :businessNameFolded, :streetFolded, :recordDate)
        SQL;

    public const UPDATE = <<<'SQL'
        UPDATE juridical_entities
        SET business_name = :businessName, legal_name = :legalName, street = :street,
            phone_number = :phoneNumber, business_type = :businessType, country_code = :countryCode,
            source_directory_id = :sourceDirectoryId, source_line = :sourceLine,
            business_name_folded = :businessNameFolded, street_folded = :streetFolded, updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
        SQL;
}
