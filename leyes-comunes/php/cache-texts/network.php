<?php
declare(strict_types=1);

// Which addresses may be fetched, and where a redirect leads.

/** Loopback, private, link-local and other reserved addresses (the same ones as isPrivateHost in js/dataset/checks.js). */
function isPrivateAddress(string $ip): bool
{
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return true;
    }
    // What the filter lets through: shared address space (100.64.0.0/10) and IPv4-mapped IPv6 (::ffff:127.0.0.1).
    return preg_match('/^100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\./', $ip) === 1
        || str_starts_with((string) inet_pton($ip), str_repeat("\0", 10) . "\xff\xff");
}

/** @return list<string> every address the host resolves to */
function resolveHost(string $host): array
{
    $host = trim($host, '[]');
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        return [$host];
    }
    $ips = [];
    foreach (@dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $record) {
        $ips[] = $record['ip'] ?? $record['ipv6'] ?? '';
    }
    foreach (@gethostbynamel($host) ?: [] as $ip) {
        $ips[] = $ip;
    }
    return array_values(array_unique(array_filter($ips)));
}

/** "https://host[:port]" of a parsed URL. @param array<string, int|string> $parts parse_url() */
function originOf(array $parts): string
{
    return strtolower(($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? '')) . (isset($parts['port']) ? ':' . $parts['port'] : '');
}

/** Absolute URL for a Location header relative to the URL that sent it. */
function resolveRedirect(string $base, string $location): string
{
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $location)) {
        return $location;
    }
    $parts = parse_url($base) ?: [];
    $origin = originOf($parts);
    if (str_starts_with($location, '//')) {
        return ($parts['scheme'] ?? 'http') . ':' . $location;
    }
    if (str_starts_with($location, '/')) {
        return $origin . $location;
    }
    if (str_starts_with($location, '?')) {
        return $origin . ($parts['path'] ?? '/') . $location; // only the query changes: the page stays
    }
    $dir = preg_replace('#/[^/]*$#', '/', $parts['path'] ?? '/');
    return $origin . $dir . $location;
}
