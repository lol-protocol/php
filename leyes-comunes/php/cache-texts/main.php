<?php
declare(strict_types=1);

// The run: read the options and the bundle, go through every country's plan, print the totals.

/** @return array<string, mixed> the bundle of index.json, or usage() when it is missing or an unknown folder is asked for */
function loadBundleOrExit(array $options): array
{
    $bundleFile = builtDir() . '/index.json';
    $bundle = is_file($bundleFile) ? json_decode((string) file_get_contents($bundleFile), true) : null;
    if (!is_array($bundle) || !isset($bundle[BUNDLE_KEY])) {
        usage(BUNDLE_KEY . '/index.json not found. Run: npm run build');
    }
    $known = array_column($bundle[BUNDLE_KEY], 'tld');
    foreach ($options['only'] as $tld) {
        if (!in_array($tld, $known, true)) {
            usage("unknown " . UNIT . " folder \"$tld\"");
        }
    }
    return $bundle;
}

/**
 * @param array<string, mixed> $country
 * @param array<string, mixed> $options
 * @param array<string, mixed> $fieldSources
 * @param array<string, mixed> $run
 */
function runCountry(array $country, array $options, array $fieldSources, array &$run): void
{
    $tld = $country['tld'];
    $dir = cacheDir() . "/$tld/texts";
    $previous = loadIndex($dir);
    $entries = [];
    $used = [];
    foreach (plannedDownloads($country, $fieldSources) as $job) {
        $base = $job['base'];
        $slug = $base;
        for ($n = 2; isset($used[$slug]); $n++) {
            $slug = "$base-$n";
        }
        $used[$slug] = true;
        $entry = runJob($job, $slug, "$tld/$slug", $dir, $previous[$slug] ?? null, $options, $run);
        if ($entry !== null) {
            $entries[$slug] = $entry;
        }
    }
    if (!$options['dryRun'] && ($entries || $previous)) { // with nothing left to fetch, the old texts still go
        writeIndexAndPrune($dir, $tld, $entries);
    }
}

function main(array $argv): int
{
    $options = parseOptions($argv);

    if ($options['convert']) {
        $page = HtmlToText::convert(HtmlToText::toUtf8((string) stream_get_contents(STDIN)));
        echo $page['markdown'], "\n";
        return 0;
    }

    $bundle = loadBundleOrExit($options);
    $run = ['totals' => ['new' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'failed' => 0], 'problems' => [], 'robots' => [], 'first' => true];
    $fieldSources = $options['fieldSources'] ? loadFieldSources(sourceDir()) : [];

    foreach ($bundle[BUNDLE_KEY] as $country) {
        if ($options['only'] && !in_array($country['tld'], $options['only'], true)) {
            continue;
        }
        runCountry($country, $options, $fieldSources, $run);
    }

    if (!$options['dryRun']) {
        $t = $run['totals'];
        echo sprintf("\nDone: %d new, %d updated, %d unchanged, %d skipped, %d failed\n", $t['new'], $t['updated'], $t['unchanged'], $t['skipped'], $t['failed']);
    }
    return 0;
}
