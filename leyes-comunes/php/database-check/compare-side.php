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

/** @return int how many rows the CSV has */
function compareSources(PDO $pdo, array $settings, array $expected, callable $fail): int
{
    $text = fn ($v) => $v === null ? '' : (string) $v;
    $onlyLaw = [];
    foreach ($expected as $row) {
        $onlyLaw[$row['country_code']][] = $row['law_name'];
    }
    $urls = [];
    foreach (readSideCsv($settings, 'source_urls.csv') as $row) {
        $urls[$row['source_id']] = $row['url'];
    }
    $csv = [];
    foreach (readSideCsv($settings, 'field_sources.csv') as $row) {
        $law = $row['law_name'] !== '' ? $row['law_name'] : ($onlyLaw[$row['country_code']][0] ?? '');
        $csv[] = implode("\t", [$row['country_code'], $law, $row['field'], $urls[$row['source_id']] ?? '(unknown source_id ' . $row['source_id'] . ')', $row['confidence'], $row['checked']]);
    }
    $db = [];
    foreach ($pdo->query("SELECT p.code AS code, l.law_name AS law_name, s.field AS field, s.url AS url, s.confidence AS confidence, s.checked AS checked
        FROM field_sources s JOIN {$settings['laws']} l ON l.law_id = s.law_id JOIN {$settings['parent']} p ON p.{$settings['parentKey']} = l.{$settings['parentKey']}") as $row) {
        $db[] = implode("\t", [$row['code'], $row['law_name'], $row['field'], $row['url'], $row['confidence'], $text($row['checked'])]);
    }
    compareKeys('field_sources', $csv, $db, $fail);
    return count($csv);
}

function compareChanges(PDO $pdo, array $settings, callable $fail): int
{
    $text = fn ($v) => $v === null ? '' : (string) $v;
    $csv = [];
    foreach (readSideCsv($settings, 'changes.csv') as $row) {
        $csv[] = implode("\t", [$row['date'], $row['country_code'], $row['law_name'], $row['field'], $row['old_value'], $row['new_value']]);
    }
    $db = [];
    foreach ($pdo->query('SELECT changed_on, jurisdiction_code, law_name, field, old_value, new_value FROM law_changes') as $row) {
        $db[] = implode("\t", [$row['changed_on'], $row['jurisdiction_code'], $row['law_name'], $row['field'], $text($row['old_value']), $text($row['new_value'])]);
    }
    compareKeys('law_changes', $csv, $db, $fail);
    return count($csv);
}

function compareTranslations(PDO $pdo, array $settings, callable $fail): int
{
    $csv = [];
    foreach (readSideCsv($settings, 'value_translations.csv') as $row) {
        $csv[] = implode("\t", [$row['lang'], $row['source'], $row['text']]);
    }
    $db = [];
    foreach ($pdo->query('SELECT lang, source_text, translated_text FROM value_translations') as $row) {
        $db[] = implode("\t", [$row['lang'], $row['source_text'], $row['translated_text']]);
    }
    compareKeys('value_translations', $csv, $db, $fail);
    return count($csv);
}
