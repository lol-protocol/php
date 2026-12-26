<?php
declare(strict_types=1);

// One download of the plan: fetch, read the page, store its text, and say what happened.

/**
 * The validators of the cached copy (so the server can answer 304), when that copy is still the right one.
 *
 * @param array<string, mixed>|null $old
 * @return list<string>
 */
function conditionalHeaders(?array $old, bool $reusable, bool $force): array
{
    $conditional = [];
    if ($reusable && !$force && $old !== null) {
        if (!empty($old['etag'])) {
            $conditional[] = 'If-None-Match: ' . $old['etag'];
        }
        if (!empty($old['lastModified'])) {
            $conditional[] = 'If-Modified-Since: ' . $old['lastModified'];
        }
    }
    return $conditional;
}

/**
 * Fetches one URL and returns its index entry (null when only planned), counting the outcome in $run.
 *
 * @param array{url: string, name: string} $job
 * @param array<string, mixed>|null $old        its entry in the previous index
 * @param array<string, mixed> $options
 * @param array<string, mixed> $run             totals, problems, robots cache and whether it is the first request
 * @return array<string, mixed>|null
 */
function runJob(array $job, string $slug, string $label, string $dir, ?array $old, array $options, array &$run): ?array
{
    $url = $job['url'];
    $ext = $options['format'];
    if ($options['dryRun']) {
        echo "[plan] $label.$ext  <-  $url\n";
        return null;
    }
    if (!$run['first'] && $options['delay'] > 0) {
        usleep((int) ($options['delay'] * 1_000_000));
    }
    $run['first'] = false;

    $haveFile = $old !== null && ($old['status'] ?? '') === 'ok' && isCacheFileName($old['file'] ?? null) && is_file("$dir/{$old['file']}");
    // Validators only make sense for the same URL and the same output file; otherwise a 304 would keep stale text.
    $reusable = $haveFile && ($old['source'] ?? '') === $url && $old['file'] === "$slug.$ext";
    $conditional = conditionalHeaders($old, $reusable, $options['force']);
    $mayFetch = makeMayFetch($run['robots'], $options);
    $response = fetchUrl($url, $conditional, $options['timeout'], $options['allowPrivate'], $mayFetch);
    $stamp = now();
    $page = readPage($url, $response, $options, $reusable);

    if ($page['notModified']) {
        $run['totals']['unchanged']++;
        echo "[same] $label  (304 not modified)\n";
        unset($old['lastError']); // the page answers again: the failure of an earlier run is over
        return ['law' => $job['name'], 'checkedAt' => $stamp] + $old;
    }
    if ($page['failure'] !== null || $page['skip'] !== null) {
        return failedEntry($job, $slug, $label, $page, $old, $haveFile, $stamp, $run);
    }
    return storeText($job, $slug, $label, $dir, $page, $response, $old, $haveFile, $stamp, $options, $run);
}
