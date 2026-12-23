<?php
declare(strict_types=1);

// Validators (ETag, Last-Modified), 304 answers and gzip output.

/** Sends validators and short-circuits with 304 when the client copy is still good. */
function conditional(string $seed, int $mtime): void
{
    $etag = 'W/"' . $seed . '"';
    header('ETag: ' . $etag);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('Cache-Control: public, max-age=' . CACHE_MAX_AGE);
    header('Vary: Accept-Encoding');

    $fresh = false;
    $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? null;
    if ($ifNoneMatch !== null) {
        foreach (explode(',', $ifNoneMatch) as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '*' || preg_replace('#^W/#', '', $candidate) === preg_replace('#^W/#', '', $etag)) {
                $fresh = true;
                break;
            }
        }
    } elseif (!empty($_SERVER['HTTP_IF_MODIFIED_SINCE'])) {
        $since = strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']);
        $fresh = $since !== false && $since >= $mtime;
    }
    if ($fresh) {
        http_response_code(304);
        exit;
    }
}

/** Starts the gzip-compressed output, when the extension is there. */
function startOutput(string $contentType): void
{
    header('Content-Type: ' . $contentType);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        exit;
    }
    if (function_exists('ob_gzhandler')) {
        ob_start('ob_gzhandler');
    }
}

/** Validators of a response made from one file: its modification time, size and a variant tag. */
function fileSeed(string $path, string $variant): array
{
    $mtime = (int) filemtime($path);
    return [dechex($mtime) . '-' . dechex((int) filesize($path)) . '-' . $variant, $mtime];
}
