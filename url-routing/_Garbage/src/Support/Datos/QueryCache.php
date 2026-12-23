<?php

declare(strict_types=1);

namespace App\Support\Datos;

use App\Support\Datos\Cache\Etiquetas;
use App\Support\Datos\Cache\Mantenimiento;

/**
 * In-process request-scoped cache. Static state lives only for the lifetime
 * of the PHP process handling the current request (or worker, under
 * PHP-FPM/Swoole) — it is not shared across requests or servers. Use it to
 * avoid recomputing the same query within a single request, not as a
 * substitute for a real shared cache (Redis/Memcached).
 *
 * @deprecated Sin uso desde que se comprobó (2026-11-07): solo su propia prueba (QueryCacheTest) la llama; ningún
 *             código de la aplicación. Se conserva como referencia, no se borra. Tres rarezas comprobadas que
 *             no se arreglan porque nada depende de ellas: has() da falso para un null guardado (get() no
 *             distingue «no está» de «es null»); set() sobre la misma llave repite la llave en la lista de su
 *             etiqueta; getStats() lanza TypeError con un valor que json_encode() no puede codificar (texto
 *             que no es UTF-8). Quien la use de nuevo debe arreglarlas antes.
 */
class QueryCache
{
    use Etiquetas;
    use Mantenimiento;

    /** @var array<string, array<string, mixed>> */
    private static array $cache = [];
    /** @var array<string, list<string>> */
    private static array $tags = [];
    /** @var array<string, list<string>> */
    private static array $dependencies = [];

    public static function remember(string $key, int $ttl, callable $callback): mixed
    {
        if (isset(self::$cache[$key])) {
            $item = self::$cache[$key];
            if ($item['expiry'] > time()) {
                return $item['value'];
            }
            unset(self::$cache[$key]);
        }

        $value = $callback();
        self::set($key, $value, $ttl);
        return $value;
    }

    /**
     * @param list<string> $tags
     */
    public static function set(string $key, mixed $value, int $ttl = 3600, array $tags = []): void
    {
        self::$cache[$key] = [
            'value' => $value,
            'expiry' => time() + $ttl,
            'tags' => $tags,
            'created' => time(),
        ];

        foreach ($tags as $tag) {
            if (!isset(self::$tags[$tag])) {
                self::$tags[$tag] = [];
            }
            self::$tags[$tag][] = $key;
        }
    }

    public static function get(string $key): mixed
    {
        if (!isset(self::$cache[$key])) {
            return null;
        }

        $item = self::$cache[$key];
        if ($item['expiry'] <= time()) {
            self::forget($key);
            return null;
        }

        return $item['value'];
    }

    public static function has(string $key): bool
    {
        return self::get($key) !== null;
    }

    public static function forget(string $key): void
    {
        if (isset(self::$cache[$key])) {
            $tags = self::$cache[$key]['tags'];
            unset(self::$cache[$key]);

            foreach ($tags as $tag) {
                if (isset(self::$tags[$tag])) {
                    self::$tags[$tag] = array_values(array_filter(
                        self::$tags[$tag],
                        fn($k) => $k !== $key
                    ));
                }
            }
        }
    }
}
