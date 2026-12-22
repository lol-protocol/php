<?php
declare(strict_types=1);

// The data folders (built/, source/, cache/), overridable with LAWS_DATA_DIR.

/** The folder of `$constant` (BUILT_DIR, SOURCE_DIR or CACHE_DIR); LAWS_DATA_DIR puts all three in one folder (tests, another checkout). */
function dataFolder(string $constant): string
{
    return rtrim(getenv('LAWS_DATA_DIR') ?: constant($constant), '/');
}

/** Where the build writes index.json. */
function builtDir(): string
{
    return dataFolder('BUILT_DIR');
}

/** The hand-edited CSVs (field_sources.csv, source_urls.csv). */
function sourceDir(): string
{
    return dataFolder('SOURCE_DIR');
}

/** Where the downloaded texts go: {tld}/texts/. */
function cacheDir(): string
{
    return dataFolder('CACHE_DIR');
}
