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

const DATA_DIR = __DIR__ . '/jurisdictions';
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

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD, OPTIONS');
    fail(405, 'Only GET, HEAD and OPTIONS are supported');
}

$action = (string) ($_GET['action'] ?? '');

switch ($action) {
    case 'jurisdictions':
        sendListing();

    case 'bundle':
        sendJsonFile(bundlePath());

    case 'jurisdiction':
        $tld = tldParam();
        sendWrappedJsonFile(existingFile(DATA_DIR . "/$tld/laws.json", "No data for jurisdiction: $tld"));

    case 'jurisdiction_info':
        $tld = tldParam();
        sendWrappedJsonFile(existingFile(DATA_DIR . "/$tld/info.json", "No data for jurisdiction: $tld"));

    case 'jurisdiction_csv':
        $tld = tldParam();
        sendFile(existingFile(DATA_DIR . "/$tld/laws.csv", "No data for jurisdiction: $tld"), 'text/csv; charset=utf-8');

    case 'texts':
        $tld = tldParam();
        $index = DATA_DIR . "/$tld/texts/index.json";
        if (!is_file($index)) {
            if (!is_dir(DATA_DIR . "/$tld")) {
                fail(404, "No data for jurisdiction: $tld");
            }
            header('Content-Type: application/json; charset=utf-8');
            echo '{"data":[]}';
            exit;
        }
        sendFile($index, 'application/json; charset=utf-8', '{"data":', '}');

    case 'text':
        $tld = tldParam();
        $slug = slugParam();
        foreach (['md' => 'text/markdown; charset=utf-8', 'txt' => 'text/plain; charset=utf-8'] as $ext => $type) {
            $file = DATA_DIR . "/$tld/texts/$slug.$ext";
            if (is_file($file)) {
                sendFile($file, $type);
            }
        }
        fail(404, "No cached text for $tld/$slug");

    default:
        fail(400, 'Unknown action. Use: jurisdictions, bundle, jurisdiction, jurisdiction_info, jurisdiction_csv, texts, text');
}
