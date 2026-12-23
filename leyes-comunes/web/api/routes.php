<?php
declare(strict_types=1);

// The request: which methods are allowed and what each ?action= does. The names of the actions come from the
// constants api.php defines: BUNDLE_KEY (the list), UNIT, UNIT_info and UNIT_csv.

function checkMethod(): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    if ($method !== 'GET' && $method !== 'HEAD') {
        header('Allow: GET, HEAD, OPTIONS');
        fail(405, 'Only GET, HEAD and OPTIONS are supported');
    }
}

/** The files of one entry (a country or a jurisdiction), by the action that serves them. */
function unitRoutes(): array
{
    return [
        UNIT => ['laws.json', fn (string $file) => sendWrappedJsonFile($file)],
        UNIT . '_info' => ['info.json', fn (string $file) => sendWrappedJsonFile($file)],
        UNIT . '_csv' => ['laws.csv', fn (string $file) => sendFile($file, 'text/csv; charset=utf-8')],
    ];
}

function sendTexts(string $tld): never
{
    $index = CACHE_DIR . "/$tld/texts/index.json";
    if (!is_file($index)) {
        if (!is_dir(BUILT_DIR . "/$tld")) {
            fail(404, 'No data for ' . UNIT . ": $tld");
        }
        header('Content-Type: application/json; charset=utf-8');
        echo '{"data":[]}';
        exit;
    }
    sendFile($index, 'application/json; charset=utf-8', '{"data":', '}');
}

function sendText(string $tld, string $slug): never
{
    foreach (['md' => 'text/markdown; charset=utf-8', 'txt' => 'text/plain; charset=utf-8'] as $ext => $type) {
        $file = CACHE_DIR . "/$tld/texts/$slug.$ext";
        if (is_file($file)) {
            sendFile($file, $type);
        }
    }
    fail(404, "No cached text for $tld/$slug");
}

function route(string $action): never
{
    $unitRoutes = unitRoutes();
    if ($action === BUNDLE_KEY) {
        sendListing();
    }
    if ($action === 'bundle') {
        sendJsonFile(bundlePath());
    }
    if (isset($unitRoutes[$action])) {
        [$name, $send] = $unitRoutes[$action];
        $tld = tldParam();
        $send(existingFile(BUILT_DIR . "/$tld/$name", 'No data for ' . UNIT . ": $tld"));
    }
    if ($action === 'texts') {
        sendTexts(tldParam());
    }
    if ($action === 'text') {
        sendText(tldParam(), slugParam());
    }
    fail(400, 'Unknown action. Use: ' . implode(', ', [BUNDLE_KEY, 'bundle', ...array_keys($unitRoutes), 'texts', 'text']));
}
