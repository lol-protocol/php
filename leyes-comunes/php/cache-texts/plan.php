<?php
declare(strict_types=1);

// What to download from the dataset, and what is already cached.

/**
 * What to download for one jurisdiction: each law's reference URL and, with --field-sources, the other URLs that
 * back its fields (one download per distinct URL, named "<law slug>--<8 hex of the URL's sha1>").
 *
 * @return list<array{name: string, url: string, base: string}>
 */
function plannedDownloads(array $country, array $fieldSources): array
{
    $jobs = [];
    foreach ($country['laws'] as $law) {
        $name = (string) $law['law_name'];
        $main = (string) ($law[URL_FIELD] ?? '');
        $base = slugify($name);
        if (preg_match('#^https?://#i', $main)) {
            $jobs[] = ['name' => $name, 'url' => $main, 'base' => $base];
        }
        $code = strtoupper((string) ($country['code'] ?? ''));
        // A row with an empty law_name belongs to the only law of its country (the convention of field_sources.csv).
        $byUrl = $fieldSources["$code|$name"] ?? [];
        if (count($country['laws']) === 1) {
            foreach ($fieldSources["$code|"] ?? [] as $url => $fields) {
                $byUrl[$url] = array_values(array_unique(array_merge($byUrl[$url] ?? [], $fields)));
            }
        }
        foreach ($byUrl as $url => $fields) {
            $url = (string) $url;
            if ($url === $main) {
                continue;
            }
            $jobs[] = ['name' => "$name (" . implode(', ', $fields) . ')', 'url' => (string) $url, 'base' => $base . '--' . substr(sha1((string) $url), 0, 8)];
        }
    }
    return $jobs;
}

/** Cached text files are only ever named like `some-slug.md`: never trust a path read from index.json. */
function isCacheFileName(mixed $name): bool
{
    return is_string($name) && preg_match('/\A[a-z0-9][a-z0-9-]*\.(md|txt)\z/', $name) === 1;
}

/** @return array<string, array<string,mixed>> index entries by slug */
function loadIndex(string $dir): array
{
    $file = "$dir/index.json";
    $entries = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    $bySlug = [];
    foreach (is_array($entries) ? $entries : [] as $entry) {
        if (isset($entry['slug'])) {
            $bySlug[$entry['slug']] = $entry;
        }
    }
    return $bySlug;
}
