<?php
declare(strict_types=1);

// Turning a response into the text that is stored, and the file it is stored in.

/** @return array{text: string, title: string}|string  the text, or the reason it was skipped */
function extractText(string $body, array $headers): array|string
{
    $contentType = strtolower($headers['content-type'] ?? '');
    $charset = preg_match('/charset\s*=\s*["\']?([\w\-:.]+)/i', $contentType, $m) ? $m[1] : null;

    if (str_contains($contentType, 'pdf')) {
        $text = pdfToText($body);
        // Without pdftotext (poppler-utils), or when it cannot read the file, the PDF is skipped as before.
        return $text === null ? 'PDF documents are not converted' : ['text' => $text, 'title' => ''];
    }
    $looksHtml = str_contains($contentType, 'html') || ($contentType === '' && preg_match('/^\s*</', $body));
    if ($looksHtml) {
        $page = HtmlToText::convert(HtmlToText::toUtf8($body, $charset));
        return ['text' => $page['markdown'], 'title' => $page['title']];
    }
    if (str_starts_with($contentType, 'text/plain')) {
        return ['text' => trim(HtmlToText::toUtf8($body, $charset)), 'title' => ''];
    }
    return 'unsupported content type: ' . ($contentType ?: 'unknown');
}

function limitText(string $text, int $maxKb): string
{
    $limit = $maxKb * 1024;
    if (strlen($text) <= $limit) {
        return $text;
    }
    $cut = substr($text, 0, $limit);
    $paragraph = strrpos($cut, "\n\n");
    return rtrim($paragraph !== false && $paragraph > $limit / 2 ? substr($cut, 0, $paragraph) : mb_strcut($cut, 0, $limit)) . "\n\n[… truncated]";
}

function renderFile(string $format, string $text, array $meta): string
{
    $json = static fn(string $v): string => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($format === 'txt') {
        $plain = preg_replace('/^#{1,6}\s+/m', '', $text);
        return "{$meta['law']}\nSource: {$meta['source']}\nFetched: {$meta['fetched']}\n\n$plain\n";
    }
    return "---\nsource: {$json($meta['source'])}\nlaw: {$json($meta['law'])}\ntitle: {$json($meta['title'])}\nfetched: {$json($meta['fetched'])}\n---\n\n$text\n";
}
