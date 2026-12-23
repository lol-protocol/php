<?php
declare(strict_types=1);

// The master CSV and the files next to it, as the check expects to find them in the database.

/** @return array{headers: array, expected: array, codes: array} */
function readMasterCsv(string $path): array
{
    ['header' => $headers, 'rows' => $rows] = csvReadFile($path);
    $expected = [];
    $codes = [];
    foreach ($rows as $data) {
        $expected[$data['country_code'] . "\t" . $data['law_name']] = $data;
        $codes[$data['country_code']] = ['name' => $data['country_name'], 'region' => $data['region']];
    }
    return ['headers' => $headers, 'expected' => $expected, 'codes' => $codes];
}

/** The folder of the master CSV and its side files. */
function sideFolder(array $settings): string
{
    return MODULE_DIR . '/' . dirname($settings['csv']);
}

/** The rows of a side file (field_sources.csv…); a missing file is no rows. */
function readSideCsv(array $settings, string $file): array
{
    return csvReadRows(sideFolder($settings) . '/' . $file);
}
