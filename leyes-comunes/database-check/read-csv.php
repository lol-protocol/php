<?php
// The master CSV and the files next to it, as the check expects to find them in the database.

/** @return array{headers: array, expected: array, codes: array} */
function readMasterCsv(string $path): array
{
    $file = fopen($path, 'r');
    $headers = fgetcsv($file);
    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
    $expected = [];
    $codes = [];
    while (($row = fgetcsv($file)) !== false) {
        if ($row === [null]) {
            continue;
        }
        $data = array_combine($headers, $row);
        $expected[$data['country_code'] . "\t" . $data['law_name']] = $data;
        $codes[$data['country_code']] = ['name' => $data['country_name'], 'region' => $data['region']];
    }
    fclose($file);
    return ['headers' => $headers, 'expected' => $expected, 'codes' => $codes];
}

/** The rows of a side file (field_sources.csv…); a missing file is no rows. */
function readSideCsv(array $settings, string $file): array
{
    $path = LEYES_MODULO . '/' . dirname($settings['csv']) . '/' . $file;
    if (!file_exists($path)) {
        return [];
    }
    $handle = fopen($path, 'r');
    $names = fgetcsv($handle);
    $names[0] = preg_replace('/^\xEF\xBB\xBF/', '', $names[0]);
    $rows = [];
    while (($row = fgetcsv($handle)) !== false) {
        if ($row !== [null]) {
            $rows[] = array_combine($names, $row);
        }
    }
    fclose($handle);
    return $rows;
}
