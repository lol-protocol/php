<?php

declare(strict_types=1);

namespace App\Support\Seguridad\RateLimiter;

/**
 * La IP del cliente. Client-supplied headers (X-Forwarded-For) are only honored
 * when the direct peer is a proxy listed in TRUSTED_PROXIES; otherwise any
 * client could send a fresh fake IP per request and never hit the limit.
 */
final class IpCliente
{
    public static function obtener(): string
    {
        $remote = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $trusted = self::proxiesDeConfianza();

        if (!in_array($remote, $trusted, true)) {
            return $remote;
        }

        $forwarded = array_map('trim', explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')));

        // Walk right to left: the rightmost hop not added by one of our own
        // proxies is the first address we can't have been lied to about.
        foreach (array_reverse($forwarded) as $ip) {
            if ($ip !== '' && !in_array($ip, $trusted, true)) {
                return $ip;
            }
        }

        return $remote;
    }

    /** @return string[] */
    private static function proxiesDeConfianza(): array
    {
        $raw = (string)getenv('TRUSTED_PROXIES');
        return array_values(array_filter(array_map('trim', explode(',', $raw)), fn($ip) => $ip !== ''));
    }
}
