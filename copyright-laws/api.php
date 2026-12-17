<?php
declare(strict_types=1);

/**
 * Copyright Laws API (read-only). See API.md.
 *
 *   ?action=jurisdictions               jurisdictions with law counts (+ dataset version)
 *   ?action=bundle                      the whole dataset, same file the web app loads
 *   ?action=jurisdiction&tld=us         laws of one jurisdiction (JSON)
 *   ?action=jurisdiction_info&tld=us    jurisdiction metadata
 *   ?action=jurisdiction_csv&tld=us     laws of one jurisdiction (CSV)
 *   ?action=texts&tld=us                cached reference texts available for a jurisdiction
 *   ?action=text&tld=us&slug=...        one cached reference text (Markdown / plain text)
 *
 * Every response carries ETag + Last-Modified, so clients revalidate with a
 * cheap 304 instead of downloading the data again, and is gzip-compressed.
 */

const BUILT_DIR = __DIR__ . '/jurisdictions/built';
const CACHE_DIR = __DIR__ . '/jurisdictions/cache'; // the downloaded texts (not in git)
const BUNDLE_KEY = 'jurisdictions';
const CACHE_MAX_AGE = 300;
const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
const UNIT = 'jurisdiction'; // what one entry of the dataset is called in error messages

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, If-None-Match, If-Modified-Since');
header('X-Content-Type-Options: nosniff');

require __DIR__ . '/api/params.php';
require __DIR__ . '/api/cache.php';
require __DIR__ . '/api/send.php';
require __DIR__ . '/api/listing.php';
require __DIR__ . '/api/routes.php';

checkMethod();
route((string) ($_GET['action'] ?? ''));
