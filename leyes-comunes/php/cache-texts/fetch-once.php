<?php
declare(strict_types=1);

// One HTTP request: the pinned IP, the size limit, the conditional headers.

/** One request, no redirect handling. @return array{status: int, headers: array<string,string>, body: string, error: ?string, finalUrl: string} */
function fetchOnce(string $url, array $conditional, int $timeout, ?string $pinnedIp): array
{
    $headers = [];
    $body = '';
    $tooBig = false;

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_USERAGENT => USER_AGENT,
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => array_merge(
            ['Accept: text/html,application/xhtml+xml,text/plain;q=0.8,*/*;q=0.5', 'Accept-Language: en,*;q=0.5'],
            $conditional
        ),
        CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers): int {
            if (str_starts_with($line, 'HTTP/')) {
                $headers = [];
            } elseif (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $headers[strtolower(trim($name))] = trim($value);
            }
            return strlen($line);
        },
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$tooBig): int {
            $body .= $chunk;
            if (strlen($body) > MAX_DOWNLOAD_BYTES) {
                $tooBig = true;
                return 0;
            }
            return strlen($chunk);
        },
    ]);
    if ($pinnedIp !== null) {
        // Connect to the address that was just checked, so DNS cannot change its answer in between.
        $parts = parse_url($url) ?: [];
        $port = $parts['port'] ?? (strtolower($parts['scheme'] ?? '') === 'https' ? 443 : 80);
        curl_setopt($ch, CURLOPT_RESOLVE, [($parts['host'] ?? '') . ":$port:$pinnedIp"]);
    }
    $ca = getenv('CURL_CA_BUNDLE') ?: getenv('SSL_CERT_FILE');
    if ($ca && is_readable($ca)) {
        curl_setopt($ch, CURLOPT_CAINFO, $ca);
    }

    curl_exec($ch);
    $result = [
        'status' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
        'headers' => $headers,
        'body' => $body,
        'error' => $tooBig ? 'page larger than ' . (MAX_DOWNLOAD_BYTES / 1048576) . ' MB' : (curl_errno($ch) ? curl_error($ch) : null),
        'finalUrl' => (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL),
    ];
    curl_close($ch);
    return $result;
}
