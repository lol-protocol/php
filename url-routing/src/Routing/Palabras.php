<?php

declare(strict_types=1);

namespace App\Routing;

/** The words a site routes itself, for RegistroDeUrls to keep as they are. */
final class Palabras
{
    /**
     * The files for crawlers, the reserved paths and the segments of the old URLs the site redirects. They are in the route
     * config, not typed by a visitor.
     *
     * @param array<string, mixed> $config
     * @return list<string>
     */
    public static function de(array $config): array
    {
        $palabras = array_merge(
            array_map('strval', array_keys($config['archivos'] ?? [])),
            array_map('strval', array_keys($config['reserved'] ?? [])),
            array_map('strval', array_keys($config['redirect'] ?? []))
        );
        foreach ($config['redirect'] ?? [] as $desde => $hacia) {
            $palabras = array_merge($palabras, explode('/', (string)$desde), explode('/', (string)$hacia));
        }

        return array_values(array_unique(array_filter(array_map('strtolower', $palabras), static fn(string $p): bool => $p !== '' && !str_contains($p, '/'))));
    }
}
