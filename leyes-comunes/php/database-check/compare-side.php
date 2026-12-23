<?php
declare(strict_types=1);

// The side files (field sources, changes, translations), row by row: the key of a row is all its columns joined.

function compareKeys(string $label, array $csvKeys, array $dbKeys, callable $fail): void
{
    $show = fn (string $key) => mb_strimwidth(str_replace("\t", ' | ', $key), 0, 90, '…');
    $csvCount = array_count_values($csvKeys);
    $dbCount = array_count_values($dbKeys);
    foreach ($csvCount as $key => $n) {
        if (($dbCount[$key] ?? 0) !== $n) {
            $fail("$label: \"" . $show((string) $key) . "\" appears $n time(s) in the CSV, " . ($dbCount[$key] ?? 0) . ' in the database');
        }
    }
    foreach (array_diff_key($dbCount, $csvCount) as $key => $n) {
        $fail("$label: \"" . $show((string) $key) . '" is in the database but not in the CSV');
    }
}

/** One key per row: those columns joined. A NULL is an empty cell, as in the CSV. */
function rowKeys(iterable $rows, array $columns): array
{
    $keys = [];
    foreach ($rows as $row) {
        $keys[] = implode("\t", array_map(fn (string $column) => (string) ($row[$column] ?? ''), $columns));
    }
    return $keys;
}

/**
 * Compares the rows of a side file with those of its table.
 *
 * @param array<string, string> $columns column of the CSV => column of the table
 * @return int how many rows the CSV has
 */
function compareTable(PDO $pdo, string $table, array $csvRows, array $columns, callable $fail): int
{
    $dbRows = $pdo->query('SELECT ' . implode(', ', $columns) . " FROM $table");
    compareKeys($table, rowKeys($csvRows, array_keys($columns)), rowKeys($dbRows, array_values($columns)), $fail);
    return count($csvRows);
}

/** @return int how many rows the CSV has */
function compareSources(PDO $pdo, array $settings, array $expected, callable $fail): int
{
    $onlyLaw = [];
    foreach ($expected as $row) {
        $onlyLaw[$row['country_code']][] = $row['law_name'];
    }
    $urls = csvReadSourceUrls(sideFolder($settings));
    $csv = [];
    foreach (readSideCsv($settings, 'field_sources.csv') as $row) {
        $row['law_name'] = $row['law_name'] !== '' ? $row['law_name'] : ($onlyLaw[$row['country_code']][0] ?? '');
        $row['url'] = $urls[$row['source_id']] ?? '(unknown source_id ' . $row['source_id'] . ')';
        $csv[] = $row;
    }
    $columns = ['country_code', 'law_name', 'field', 'url', 'confidence', 'checked'];
    $db = $pdo->query("SELECT p.code AS country_code, l.law_name, s.field, s.url, s.confidence, s.checked
        FROM field_sources s JOIN {$settings['laws']} l ON l.law_id = s.law_id JOIN {$settings['parent']} p ON p.{$settings['parentKey']} = l.{$settings['parentKey']}");
    compareKeys('field_sources', rowKeys($csv, $columns), rowKeys($db, $columns), $fail);
    return count($csv);
}

function compareChanges(PDO $pdo, array $settings, callable $fail): int
{
    return compareTable($pdo, 'law_changes', readSideCsv($settings, 'changes.csv'), [
        'date' => 'changed_on', 'country_code' => 'jurisdiction_code', 'law_name' => 'law_name',
        'field' => 'field', 'old_value' => 'old_value', 'new_value' => 'new_value',
    ], $fail);
}

function compareTranslations(PDO $pdo, array $settings, callable $fail): int
{
    return compareTable($pdo, 'value_translations', readSideCsv($settings, 'value_translations.csv'), [
        'lang' => 'lang', 'source' => 'source_text', 'text' => 'translated_text',
    ], $fail);
}
