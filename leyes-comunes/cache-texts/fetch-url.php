<?php
declare(strict_types=1);

// Fetching a URL: redirects, private addresses, the robots check before each hop.

/**
 * GET with up to five redirects. Every hop is checked: only http(s), and (unless
 * allowed) never a loopback/private address, so a reference URL cannot be used to
 * read internal services and publish the answer through the API.
 *
 * @return array{status: int, headers: array<string,string>, body: string, error: ?string, finalUrl: string, blocked?: string}
 */
function fetchUrl(string $url, array $conditional, int $timeout, bool $allowPrivate = false, ?callable $mayFetch = null): array
{
    for ($hop = 0; $hop <= 5; $hop++) {
        // Every hop is asked again: a redirect to another site must follow that site's robots.txt.
        $denied = $mayFetch !== null ? $mayFetch($url) : null;
        if (isset($denied['error'])) {
            return ['status' => 0, 'headers' => [], 'body' => '', 'error' => $denied['error'], 'finalUrl' => $url];
        }
        if (isset($denied['blocked'])) {
            return ['status' => 0, 'headers' => [], 'body' => '', 'error' => null, 'blocked' => $denied['blocked'], 'finalUrl' => $url];
        }
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
            return ['status' => 0, 'headers' => [], 'body' => '', 'error' => 'only http(s) URLs are fetched', 'finalUrl' => $url];
        }
        $pinned = null;
        if (!$allowPrivate) {
            $ips = resolveHost($parts['host']);
            if (!$ips) {
                return ['status' => 0, 'headers' => [], 'body' => '', 'error' => 'host does not resolve', 'finalUrl' => $url];
            }
            foreach ($ips as $ip) {
                if (isPrivateAddress($ip)) {
                    return ['status' => 0, 'headers' => [], 'body' => '', 'error' => "refusing to fetch a private address ($ip); use --allow-private-hosts to override", 'finalUrl' => $url];
                }
            }
            $pinned = $ips[0];
        }

        $response = fetchOnce($url, $conditional, $timeout, $pinned);
        $location = $response['headers']['location'] ?? '';
        if ($response['error'] !== null || $location === '' || !in_array($response['status'], [301, 302, 303, 307, 308], true)) {
            return $response;
        }
        $url = resolveRedirect($url, $location);
    }
    return ['status' => 0, 'headers' => [], 'body' => '', 'error' => 'too many redirects', 'finalUrl' => $url];
}
