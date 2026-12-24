<?php
declare(strict_types=1);

// Request parameters, the error response, and finding the files.

function fail(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $message], JSON_FLAGS);
    exit;
}

/** A parameter of the query as text; one sent as a list (`tld[]=us`) counts as missing. */
function queryParam(string $name): string
{
    $value = $_GET[$name] ?? '';
    return is_string($value) ? $value : '';
}

function tldParam(): string
{
    $tld = strtolower(queryParam('tld'));
    if (!preg_match('/\A[a-z]{2}\z/', $tld)) {
        fail(400, 'tld must be a 2-letter ' . UNIT . ' code, e.g. tld=us');
    }
    return $tld;
}

function slugParam(): string
{
    $slug = queryParam('slug');
    if (!preg_match('/\A[a-z0-9][a-z0-9-]{0,99}\z/', $slug)) {
        fail(400, 'slug must be lowercase letters, digits and hyphens');
    }
    return $slug;
}

function existingFile(string $path, string $notFound): string
{
    if (!is_file($path)) {
        fail(404, $notFound);
    }
    return $path;
}

function bundlePath(): string
{
    return existingFile(BUILT_DIR . '/index.json', 'Dataset not built yet. Run: npm run build');
}
