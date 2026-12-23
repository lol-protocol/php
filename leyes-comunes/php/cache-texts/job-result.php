<?php
declare(strict_types=1);

// What a download leaves behind: a failure entry, or the stored text with its index entry.

/**
 * @param array<string, mixed> $page
 * @param array<string, mixed>|null $old
 * @param array<string, mixed> $run
 * @return array<string, mixed>
 */
function failedEntry(array $job, string $slug, string $label, array $page, ?array $old, bool $haveFile, string $stamp, array &$run): array
{
    $failed = $page['failure'] !== null;
    $reason = $page['failure'] ?? $page['skip'];
    $run['totals'][$failed ? 'failed' : 'skipped']++;
    // @deprecated since 2026-12-23: written and never read, the reason is already printed below. Kept as a reference.
    $run['problems'][] = "$label: $reason";
    echo '[' . ($failed ? 'fail' : 'skip') . "] $label  $reason\n";
    return $haveFile
        ? ['checkedAt' => $stamp, 'lastError' => $reason] + $old
        : ['slug' => $slug, 'law' => $job['name'], 'source' => $job['url'], 'status' => $failed ? 'error' : 'skipped', 'error' => $reason, 'checkedAt' => $stamp];
}

/**
 * @param array<string, mixed> $page
 * @param array<string, mixed> $response
 * @param array<string, mixed>|null $old
 * @param array<string, mixed> $options
 * @param array<string, mixed> $run
 * @return array<string, mixed>
 */
function storeText(array $job, string $slug, string $label, string $dir, array $page, array $response, ?array $old, bool $haveFile, string $stamp, array $options, array &$run): array
{
    $ext = $options['format'];
    $text = $page['text'];
    $hash = hash('sha256', $text);
    $file = "$slug.$ext";
    $unchanged = $haveFile && ($old['sha256'] ?? '') === $hash && ($old['file'] ?? '') === $file;
    if (!$unchanged) {
        if ($old !== null && isCacheFileName($old['file'] ?? null) && $old['file'] !== $file) {
            @unlink("$dir/{$old['file']}"); // format changed: keep a single file per law
        }
        writeAtomic("$dir/$file", renderFile($ext, $text, [
            'source' => $job['url'],
            'law' => $job['name'],
            'title' => $page['title'],
            'fetched' => $stamp,
        ]));
    }
    $kind = $unchanged ? 'unchanged' : ($haveFile ? 'updated' : 'new');
    $run['totals'][$kind]++;
    printf("[%s] %s  %.1f KB%s\n", $unchanged ? 'same' : 'ok', $label, strlen($text) / 1024, $unchanged ? '  (text identical)' : ($haveFile ? '  (updated)' : ''));
    return [
        'slug' => $slug,
        'law' => $job['name'],
        'source' => $job['url'],
        'file' => $file,
        'status' => 'ok',
        'fetchedAt' => $unchanged ? ($old['fetchedAt'] ?? $stamp) : $stamp,
        'checkedAt' => $stamp,
        'etag' => $response['headers']['etag'] ?? null,
        'lastModified' => $response['headers']['last-modified'] ?? null,
        'sha256' => $hash,
        'chars' => mb_strlen($text),
    ];
}
