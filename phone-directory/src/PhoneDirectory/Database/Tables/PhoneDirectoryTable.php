<?php

namespace PhoneDirectory\Database\Tables;

/** La tabla de personas (phone_directory): su nombre, sus columnas y el SQL que no cambia. Sin lógica. */
final class PhoneDirectoryTable
{
    public const NAME = 'phone_directory';

    public const BASE_COLUMNS = [
        'id' => ['id'],
        'full_name' => ['string', 'NOT NULL'],
        'street' => ['string', 'NOT NULL'],
        'phone_number' => ['string'],
        ...TimestampColumns::COLUMNS,
    ];

    public const ADDED_COLUMNS = [
        'raw_name' => ['text'],
        'language' => ['string'],
        'country_code' => ['country', "NOT NULL DEFAULT 'US'"],
        'zone' => ['string'],
        'city' => ['string'],
        'source_directory_id' => ['string'],
        'source_line' => ['int'],
        'surname_soundex' => ['string'],
        'surname_phonetic' => ['string'],
        'full_name_folded' => ['string'],
        'street_folded' => ['string'],
        // LinkText::street(): "C/ Luna 3" y «Calle Luna 3» dan lo mismo; '' si la calle no tiene ninguna letra latina.
        'street_key' => ['string'],
        // PhoneKey::of(): el teléfono sin signos ni prefijo internacional; '' si no hay.
        'phone_key' => ['string'],
        'deceased_year' => ['int'],
        'deceased_evidence' => ['text'],
    ];

    public const INDEXED_COLUMNS = [
        'full_name', 'country_code', 'street', 'phone_number', 'source_directory_id',
        'surname_soundex', 'surname_phonetic', 'full_name_folded', 'street_folded',
        'street_key', 'phone_key',
    ];

    // raw_name: full_name ("Juan García López") ya no dice cuál es el primer apellido.
    public const BACKFILL_SELECT = 'SELECT id, raw_name, full_name, street, language, phone_number, country_code FROM phone_directory WHERE surname_soundex IS NULL OR full_name_folded IS NULL OR street_key IS NULL OR phone_key IS NULL';

    public const BACKFILL_UPDATE = <<<'SQL'
        UPDATE phone_directory
        SET surname_soundex = :surnameSoundex, surname_phonetic = :surnamePhonetic,
            full_name_folded = :fullNameFolded, street_folded = :streetFolded, street_key = :streetKey,
            phone_key = :phoneKey
        WHERE id = :id
        SQL;

    public const INSERT = <<<'SQL'
        INSERT INTO phone_directory (full_name, raw_name, language, country_code, zone, city, street, phone_number,
            source_directory_id, source_line, surname_soundex, surname_phonetic, full_name_folded, street_folded, street_key, phone_key, record_date)
        VALUES (:fullName, :rawName, :language, :countryCode, :zone, :city, :street, :phoneNumber,
            :sourceDirectoryId, :sourceLine, :surnameSoundex, :surnamePhonetic, :fullNameFolded, :streetFolded, :streetKey, :phoneKey, :recordDate)
        SQL;

    public const UPDATE = <<<'SQL'
        UPDATE phone_directory
        SET full_name = :fullName, raw_name = :rawName, language = :language, country_code = :countryCode, zone = :zone, city = :city,
            street = :street, phone_number = :phoneNumber, source_directory_id = :sourceDirectoryId, source_line = :sourceLine,
            surname_soundex = :surnameSoundex, surname_phonetic = :surnamePhonetic,
            full_name_folded = :fullNameFolded, street_folded = :streetFolded, street_key = :streetKey, phone_key = :phoneKey,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
        SQL;
}
