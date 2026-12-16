<?php

declare(strict_types=1);

namespace App\Routing;

/** The segments of a request URI, lowercased and without the query string. */
final class Segmentos
{
    /** @return list<string> */
    public static function de(string $uri): array
    {
        $path = trim((string)strtok($uri, '?'), '/');

        return $path === '' ? [] : array_map('strtolower', explode('/', $path));
    }
}
