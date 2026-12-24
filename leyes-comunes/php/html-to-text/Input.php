<?php
declare(strict_types=1);

// The two ways in: convert an HTML string, and bring bytes to UTF-8.

trait Input
{
    /**
     * Expects UTF-8 (see toUtf8). Charset declarations are removed first: libxml would
     * otherwise decode the already-converted text a second time.
     *
     * @return array{title: string, markdown: string}
     */
    public static function convert(string $html): array
    {
        $html = preg_replace('/<meta\b[^>]*\bcharset\s*=[^>]*>/i', '', $html) ?? $html;
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $converter = new self();
        $title = $converter->title($dom);

        $body = $dom->getElementsByTagName('body')->item(0) ?? $dom->documentElement;
        $text = '';
        if ($body !== null) {
            $main = $converter->mainContent($dom);
            $text = $converter->render($main ?? $body);
            // A tiny <main> usually means the real content lives elsewhere on the page.
            if ($main !== null && mb_strlen($text) < self::MIN_USEFUL_CHARS) {
                $whole = $converter->render($body);
                if (mb_strlen($whole) > 2 * mb_strlen($text)) {
                    $text = $whole;
                }
            }
        }
        return ['title' => $title, 'markdown' => $text];
    }

    /** Null when neither mbstring nor iconv knows the charset (mbstring lacks the Arabic, Hebrew, Thai and Central European ones). */
    private static function decode(string $html, string $charset): ?string
    {
        try {
            return mb_convert_encoding($html, 'UTF-8', $charset);
        } catch (ValueError) {
            $text = function_exists('iconv') ? @iconv($charset, 'UTF-8//IGNORE', $html) : false;
            return $text === false || $text === '' ? null : $text;
        }
    }

    /** Converts to UTF-8 using the HTTP charset, a <meta> declaration, or a sensible guess. */
    public static function toUtf8(string $html, ?string $httpCharset = null): string
    {
        $html = stripUtf8Bom($html);
        $charset = $httpCharset;
        if ($charset === null || $charset === '') {
            if (preg_match('/<meta[^>]+charset\s*=\s*["\']?\s*([A-Za-z0-9_\-:.]+)/i', substr($html, 0, 4096), $m)) {
                $charset = $m[1];
            }
        }
        $declared = strtolower(trim((string) $charset));
        if (!in_array($declared, ['', 'utf-8', 'utf8'], true)) {
            $text = self::decode($html, self::BROWSER_CHARSETS[$declared] ?? $declared);
            if ($text !== null) {
                return $text;
            }
        }
        if (mb_check_encoding($html, 'UTF-8')) {
            return $html;
        }
        return mb_convert_encoding($html, 'UTF-8', 'Windows-1252');
    }
}
