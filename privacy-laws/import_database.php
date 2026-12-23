<?php
declare(strict_types=1);

/**
 * Privacy Laws Database Importer
 * Imports the master CSV into a normalized MySQL / MariaDB database.
 *
 * Usage:
 *   php import_database.php --create-schema --yes   # Drop and recreate the database schema
 *   php import_database.php --import                # Replace the tables' contents with the CSV (can be repeated)
 *   php import_database.php --validate              # Validate data integrity
 *   php import_database.php --all --yes             # All of the above
 *
 * Connection: DB_HOST (localhost), DB_PORT (3306), DB_USER (root), DB_PASSWORD (empty).
 * The importer itself is shared with copyright-laws/: leyes-comunes/php/importer.php.
 */

require __DIR__ . '/../leyes-comunes/php/importer.php';

LawsImporter::run([
    'title' => 'Privacy Laws',
    'db' => 'privacy_laws_db',
    'csv' => './countries/source/privacy_laws_master.csv',
    'schema' => './database_schema.sql',
    'parent' => 'countries',
    'parentKey' => 'country_id',
    'unit' => 'countries',
    'law' => 'privacy_laws',
    'laws' => 'laws',
    'columns' => [
        'law_name', 'jurisdiction', 'enactment_date', 'effective_date', 'scope', 'applies_to',
        'key_requirements', 'data_categories', 'retention_period', 'enforcement_authority',
        'penalties_range', 'exemptions', 'deceased_data', 'research_exemption', 'genetic_data',
        'website_url', 'language', 'frameworks', 'frameworks_not', 'notes', 'pending_change',
        'pending_date', 'data_status', 'confidence', 'last_checked',
    ],
    'required' => [
        'country_code', 'country_name', 'region', 'law_name', 'jurisdiction', 'enactment_date',
        'effective_date', 'scope', 'applies_to', 'key_requirements', 'data_categories',
        'retention_period', 'enforcement_authority', 'penalties_range', 'exemptions', 'website_url', 'language',
    ],
    'dates' => ['enactment_date', 'effective_date', 'pending_date', 'last_checked'],
    'defaults' => ['data_status' => 'curated'],
    'nonEmptyField' => 'enforcement_authority',
], $argv);
