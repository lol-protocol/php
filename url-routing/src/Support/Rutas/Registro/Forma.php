<?php

declare(strict_types=1);

namespace App\Support\Rutas\Registro;

/**
 * The shape a URL is recorded as, without its values.
 *
 * Part of App\Support\Rutas\RegistroDeUrls (its constants and state): it only holds the methods.
 */
trait Forma
{
    /**
     * The shape of $uri (its path; the query string is dropped). The case is not kept either, and a final slash is.
     *
     * @param list<string> $conocidas words the site routes itself (Router::palabras()), which are safe to keep
     */
    public static function forma(string $uri, array $conocidas = []): string
    {
        $ruta = (string)strtok($uri, '?');
        $segmentos = array_values(array_filter(explode('/', strtolower($ruta)), static fn(string $s): bool => $s !== ''));
        if ($segmentos === []) {
            return '/';
        }

        $corto = count($segmentos) > self::MAX_SEGMENTOS;
        $tokens = array_map(
            static fn(string $s): string => self::token($s, $conocidas),
            array_slice($segmentos, 0, self::MAX_SEGMENTOS)
        );
        if ($corto) {
            $tokens[] = '…';
        }

        // The final slash stays as it came: it is what tells «/6128473105» from «/6128473105/» in a 301.
        return '/' . implode('/', $tokens) . (str_ends_with($ruta, '/') ? '/' : '');
    }

    /** @param list<string> $conocidas */
    private static function token(string $segmento, array $conocidas): string
    {
        return match (true) {
            in_array($segmento, $conocidas, true) => $segmento,
            ctype_digit($segmento) => '#' . strlen($segmento),
            preg_match('/^[a-z]$/', $segmento) === 1 => $segmento,
            preg_match('/^[a-z]{2}$/', $segmento) === 1 => 'aa',
            preg_match('/^[a-z]{3}$/', $segmento) === 1 => 'aaa',
            preg_match('/^[a-z]{4,}$/', $segmento) === 1 => 'a4+',
            preg_match('/\.(' . self::EXTENSIONES . ')$/', $segmento, $m) === 1 && preg_match('/^[a-z0-9._-]+$/', $segmento) === 1 => '*.' . $m[1],
            default => '?',
        };
    }
}
