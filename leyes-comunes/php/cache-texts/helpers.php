<?php
declare(strict_types=1);

// Small helpers: slug, clock, atomic writes.

function slugify(string $text): string
{
    // Without intl, accented letters would turn into hyphens and file names would differ between hosts.
    $text = Transliterator::create('Any-Latin; Latin-ASCII; Lower()')?->transliterate($text) ?: $text;
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');
    return substr($slug, 0, 80) ?: 'law';
}

function now(): string
{
    return gmdate('Y-m-d\TH:i:s\Z');
}

function writeAtomic(string $path, string $contents): void
{
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException("Cannot create $dir");
    }
    $tmp = $path . '.tmp' . getmypid();
    if (file_put_contents($tmp, $contents) === false || !rename($tmp, $path)) {
        @unlink($tmp);
        throw new RuntimeException("Cannot write $path");
    }
}
