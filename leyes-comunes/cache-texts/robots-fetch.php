<?php
declare(strict_types=1);

// robots.txt: fetching it once per site.

/**
 * robots.txt of the URL's site, fetched once per run. A missing file (4xx) allows
 * everything; an unreachable one (5xx, network error) allows nothing, as RFC 9309 asks.
 *
 * @param array<string, array{rules: list, delay: float, unreachable?: bool, error?: string}> $cache
 * @return array{rules: list, delay: float, unreachable?: bool, error?: string}
 */
function robotsFor(string $url, array &$cache, int $timeout, bool $allowPrivate): array
{
    $parts = parse_url($url);
    $origin = strtolower(($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? '')) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if (!isset($cache[$origin])) {
        $response = fetchUrl("$origin/robots.txt", [], $timeout, $allowPrivate);
        if ($response['error'] === null && $response['status'] >= 200 && $response['status'] < 300) {
            $cache[$origin] = parseRobots(substr($response['body'], 0, 500 * 1024), robotsToken());
        } elseif ($response['error'] === null && $response['status'] >= 400 && $response['status'] < 500) {
            $cache[$origin] = ['rules' => [], 'delay' => 0.0];
        } elseif ($response['error'] !== null || $response['status'] === 0) {
            // The site itself cannot be reached (or is refused): report that, it is not a robots.txt decision.
            $cache[$origin] = ['rules' => [], 'delay' => 0.0, 'error' => $response['error'] ?? 'no response'];
        } else {
            $cache[$origin] = ['rules' => [], 'delay' => 0.0, 'unreachable' => true];
        }
    }
    return $cache[$origin];
}

/** Path + query as robots.txt rules see it. */
function robotsPath(string $url): string
{
    $parts = parse_url($url);
    return ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
}
