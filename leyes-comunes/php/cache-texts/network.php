<?php
declare(strict_types=1);

// Which addresses may be fetched, and where a redirect leads.

/** Loopback, private, link-local and other reserved addresses. */
function isPrivateAddress(string $ip): bool
{
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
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

/** Absolute URL for a Location header relative to the URL that sent it. */
function resolveRedirect(string $base, string $location): string
{
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $location)) {
        return $location;
    }
    $parts = parse_url($base);
    $origin = ($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if (str_starts_with($location, '//')) {
        return ($parts['scheme'] ?? 'http') . ':' . $location;
    }
    if (str_starts_with($location, '?')) {
        return $origin . ($parts['path'] ?? '/') . $location; // same page, another query (RFC 3986)
    }
    if (str_starts_with($location, '/')) {
        return $origin . $location;
    }
    $dir = preg_replace('#/[^/]*$#', '/', $parts['path'] ?? '/');
    return $origin . $dir . $location;
}
