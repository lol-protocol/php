<?php
declare(strict_types=1);

// The per-field sources (field_sources.csv and source_urls.csv) as the download plan needs them.

/**
 * Per-field source pages of field_sources.csv: the URLs that back a single field (protection term, penalties…),
 * which are often a different page from the law's reference URL. Each source points at its URL by `source_id`
 * (source_urls.csv stores every URL once). Grouped by "COUNTRY|law name".
 *
 * @return array<string, array<string, list<string>>>  group => url => fields it backs
 */
function loadFieldSources(string $dir): array
{
    $urls = [];
    foreach (csvReadRows("$dir/source_urls.csv") as $row) {
        $urls[$row['source_id'] ?? ''] = trim($row['url'] ?? '');
    }
    $out = [];
    foreach (csvReadRows("$dir/field_sources.csv") as $row) {
        $url = $urls[$row['source_id'] ?? ''] ?? '';
        if (!preg_match('#^https?://#i', $url)) {
            continue;
        }
        $group = strtoupper($row['country_code'] ?? '') . '|' . ($row['law_name'] ?? '');
        $field = $row['field'] ?? '';
        if ($field !== '' && !in_array($field, $out[$group][$url] ?? [], true)) {
            $out[$group][$url][] = $field;
        }
    }
    return $out;
}
