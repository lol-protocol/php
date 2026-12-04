<?php
declare(strict_types=1);

// The check made before each request: does robots.txt allow it, and how long to wait.

/**
 * @param array<string, mixed> $robots cache of robots.txt rules, by site (filled as it goes)
 * @param array<string, mixed> $options
 * @return callable(string): ?array{error?: string, blocked?: string}
 */
function makeMayFetch(array &$robots, array $options): callable
{
    return static function (string $target) use (&$robots, $options): ?array {
        $site = robotsFor($target, $robots, $options['timeout'], $options['allowPrivate']);
        if (isset($site['error'])) {
            return ['error' => $site['error']];
        }
        if (!empty($site['unreachable'])) {
            return ['blocked' => 'robots.txt answered with a server error, so the site is not fetched'];
        }
        if (!robotsAllows($site['rules'], robotsPath($target))) {
            return ['blocked' => 'disallowed by robots.txt'];
        }
        // Crawl-delay asks for more time than --delay: wait the difference (capped at 30 s).
        $extra = min(30.0, $site['delay']) - $options['delay'];
        if ($extra > 0) {
            usleep((int) ($extra * 1_000_000));
        }
        return null;
    };
}
