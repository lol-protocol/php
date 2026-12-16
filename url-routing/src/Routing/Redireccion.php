<?php

declare(strict_types=1);

namespace App\Routing;

/** The 301 a GET deserves: the site's `redirect` map (URLs that moved), or the canonical spelling of the path. */
final class Redireccion
{
    /**
     * Where $uri should be redirected to, or null when it should be served. Only GET/HEAD are redirected: a 301 turns a
     * POST into a GET and would drop its body.
     *
     * @param array<string, mixed> $config
     * @param list<string> $segments
     */
    public static function destino(array $config, array $segments, string $metodo, string $uri): ?string
    {
        if (!in_array($metodo, ['GET', 'HEAD'], true)) {
            return null;
        }

        return self::movida($config, $segments, $uri) ?? Canonica::de($uri);
    }

    /**
     * Where this path moved to, per the site's `redirect` map (the query string kept); null when it didn't.
     *
     * @param array<string, mixed> $config
     * @param list<string> $segments
     */
    private static function movida(array $config, array $segments, string $uri): ?string
    {
        $destino = $config['redirect'][implode('/', $segments)] ?? null;
        if ($destino === null) {
            return null;
        }
        $corte = strpos($uri, '?');

        return $destino . ($corte === false ? '' : substr($uri, $corte));
    }
}
