<?php
declare(strict_types=1);

// PDF text through pdftotext.

/**
 * Text of a PDF through `pdftotext` (poppler-utils), run without a shell and with a time limit.
 * Null when pdftotext is not installed, fails, times out, or finds no text (a scanned PDF).
 */
function pdfToText(string $pdf): ?string
{
    $file = tempnam(sys_get_temp_dir(), 'laws-pdf-');
    if ($file === false) {
        return null;
    }
    try {
        if (file_put_contents($file, $pdf) === false) {
            return null;
        }
        $run = runProgram(['pdftotext', '-enc', 'UTF-8', '-nopgbrk', $file, '-'], 30);
        if ($run === null || $run['exit'] !== 0) {
            return null;
        }
        $text = trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\f"], ["\n", "\n\n"], $run['output'])));
        return $text === '' ? null : $text;
    } finally {
        @unlink($file);
    }
}

/**
 * Some sites (WIPO Lex) answer the address of a PDF with the web page of its record: that is not the law's text.
 *
 * @param array<string, mixed> $response what fetchUrl returned
 */
function pdfAnsweredWithPage(string $url, array $response): bool
{
    return preg_match('/\.pdf$/i', (string) parse_url($url, PHP_URL_PATH)) === 1
        && str_contains(strtolower($response['headers']['content-type'] ?? ''), 'html');
}
