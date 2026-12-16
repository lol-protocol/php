<?php

declare(strict_types=1);

namespace App\Routing;

/** The canonical spelling of a URL: lowercase, single slashes, ending in "/" (a file name ends in its extension instead). */
final class Canonica
{
    /**
     * The canonical spelling of $uri (query string kept), or null when $uri already is canonical, or is something no
     * redirect should point at. Only plain URL characters get a redirect: a "\" in a Location can read as "//" to a
     * browser, which would send it to another host.
     */
    public static function de(string $uri): ?string
    {
        $corte = strpos($uri, '?');
        $ruta = $corte === false ? $uri : substr($uri, 0, $corte);
        $query = $corte === false ? '' : substr($uri, $corte);

        $segmentos = array_values(array_filter(explode('/', $ruta), static fn(string $s): bool => $s !== ''));
        foreach ($segmentos as $segmento) {
            if (preg_match('/^[A-Za-z0-9._~%-]+$/', $segmento) !== 1) {
                return null;
            }
        }

        $canonica = '/' . strtolower(implode('/', $segmentos));
        if ($segmentos !== [] && !str_contains(end($segmentos), '.')) {
            $canonica .= '/';
        }

        return $canonica === $ruta ? null : $canonica . ($query === '?' ? '' : $query);
    }
}
