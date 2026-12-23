<?php
declare(strict_types=1);

// The checks of the master tables: the counts, the countries, every law and column.
// Each takes `$fail`, a function that records a difference.

function compareCounts(PDO $pdo, array $settings, array $expected, array $codes, callable $fail): array
{
    $lawCount = (int) $pdo->query("SELECT COUNT(*) AS n FROM {$settings['laws']}")->fetch()['n'];
    $parentCount = (int) $pdo->query("SELECT COUNT(*) AS n FROM {$settings['parent']}")->fetch()['n'];
    if ($lawCount !== count($expected)) {
        $fail("{$settings['laws']}: " . count($expected) . " rows in the CSV, $lawCount in the database");
    }
    if ($parentCount !== count($codes)) {
        $fail("{$settings['parent']}: " . count($codes) . ' distinct codes in the CSV, ' . $parentCount . ' in the database');
    }
    return [$lawCount, $parentCount];
}

/** The parent rows (code, name, region, tld). */
function compareParents(PDO $pdo, array $settings, array $codes, callable $fail): void
{
    foreach ($pdo->query("SELECT code, name, tld, region FROM {$settings['parent']}") as $row) {
        $want = $codes[$row['code']] ?? null;
        if ($want === null) {
            $fail("{$settings['parent']}: {$row['code']} is not in the CSV");
            continue;
        }
        if ($row['name'] !== $want['name']) {
            $fail("{$row['code']}: name \"{$row['name']}\" in the database, \"{$want['name']}\" in the CSV");
        }
        if ($row['region'] !== $want['region']) {
            $fail("{$row['code']}: region \"{$row['region']}\" in the database, \"{$want['region']}\" in the CSV");
        }
        if ($row['tld'] !== strtolower($row['code'])) {
            $fail("{$row['code']}: tld \"{$row['tld']}\" should be \"" . strtolower($row['code']) . '"');
        }
    }
}

/** Every law, every column. */
function compareLaws(PDO $pdo, array $settings, array $headers, array $expected, callable $fail): void
{
    $dateColumns = ['enactment_date', 'effective_date', 'pending_date', 'last_checked'];
    $lawColumns = array_values(array_diff($headers, ['country_code', 'country_name', 'region']));
    $select = "SELECT p.code AS country_code, l." . implode(', l.', $lawColumns)
        . " FROM {$settings['laws']} l JOIN {$settings['parent']} p ON p.{$settings['parentKey']} = l.{$settings['parentKey']}";
    $seen = [];
    foreach ($pdo->query($select) as $row) {
        $key = $row['country_code'] . "\t" . $row['law_name'];
        if (isset($seen[$key])) {
            $fail("{$row['country_code']} / {$row['law_name']}: the database has it more than once");
            continue;
        }
        $seen[$key] = true;
        $want = $expected[$key] ?? null;
        if ($want === null) {
            $fail("{$row['country_code']} / {$row['law_name']}: in the database but not in the CSV");
            continue;
        }
        foreach ($lawColumns as $column) {
            $csv = $want[$column];
            if (in_array($column, $dateColumns, true)) {
                $csv = $csv === '' ? null : $csv;
            }
            if ($row[$column] !== $csv) {
                $show = fn ($v) => $v === null ? 'NULL' : '"' . mb_strimwidth($v, 0, 70, '…') . '"';
                $fail("{$row['country_code']} / {$row['law_name']} / $column: database " . $show($row[$column]) . ', CSV ' . $show($csv));
            }
        }
    }
    foreach (array_diff_key($expected, $seen) as $key => $row) {
        $fail(str_replace("\t", ' / ', $key) . ': in the CSV but not in the database');
    }
}
