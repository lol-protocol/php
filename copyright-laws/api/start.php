<?php
declare(strict_types=1);

// The API itself: headers, its parts and the answer. api.php requires it once it has defined what is the module's own:
// BUILT_DIR, CACHE_DIR, BUNDLE_KEY and UNIT.

// Asked for directly, without api.php, there is nothing to answer.
if (!defined('UNIT')) {
    http_response_code(404);
    exit;
}

const CACHE_MAX_AGE = 300;
const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, If-None-Match, If-Modified-Since');
header('X-Content-Type-Options: nosniff');

require __DIR__ . '/params.php';
require __DIR__ . '/cache.php';
require __DIR__ . '/send.php';
require __DIR__ . '/listing.php';
require __DIR__ . '/routes.php';

checkMethod();
route((string) ($_GET['action'] ?? ''));
