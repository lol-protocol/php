<?php
declare(strict_types=1);

// Sending a file, or a JSON body derived from one.

/** Sends a file, or a body derived from it (`$prefix . file . $suffix`), with caching + gzip. */
function sendFile(string $path, string $contentType, string $prefix = '', string $suffix = ''): never
{
    [$seed, $mtime] = fileSeed($path, dechex(crc32($prefix . $suffix)));
    conditional($seed, $mtime);
    startOutput($contentType);
    echo $prefix;
    readfile($path);
    echo $suffix;
    exit;
}

function sendJsonFile(string $path): never
{
    sendFile($path, 'application/json; charset=utf-8');
}

function sendWrappedJsonFile(string $path): never
{
    sendFile($path, 'application/json; charset=utf-8', '{"data":', '}');
}

/**
 * Sends a JSON body computed from a file. The validators come from the file alone, so a client whose
 * copy is still good gets its 304 without the file being read or decoded: `$build` only runs for a
 * full response.
 */
function sendJsonPayload(string $sourcePath, callable $build): never
{
    [$seed, $mtime] = fileSeed($sourcePath, 'list');
    conditional($seed, $mtime);
    startOutput('application/json; charset=utf-8');
    echo json_encode($build(), JSON_FLAGS);
    exit;
}
