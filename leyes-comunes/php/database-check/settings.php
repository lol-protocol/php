<?php
declare(strict_types=1);

// Which database and files belong to the module being checked, and the connection to it.

function checkSettings(string $module): array
{
    $settings = [
        'privacy-laws' => [
            'db' => 'privacy_laws_db', 'parent' => 'countries', 'parentKey' => 'country_id',
            'laws' => 'privacy_laws', 'csv' => 'countries/source/privacy_laws_master.csv',
        ],
        'copyright-laws' => [
            'db' => 'copyright_laws_db', 'parent' => 'jurisdictions', 'parentKey' => 'jurisdiction_id',
            'laws' => 'copyright_laws', 'csv' => 'jurisdictions/source/copyright_laws_master.csv',
        ],
    ][$module] ?? null;
    if ($settings === null) {
        fwrite(STDERR, "Unknown module folder: $module\n");
        exit(2);
    }
    return $settings;
}

function checkConnect(array $settings): PDO
{
    $host = getenv('DB_HOST') ?: 'localhost';
    $port = getenv('DB_PORT') ?: '3306';
    return new PDO(
        "mysql:host=$host;port=$port;dbname={$settings['db']};charset=utf8mb4",
        getenv('DB_USER') ?: 'root',
        getenv('DB_PASSWORD') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
}
