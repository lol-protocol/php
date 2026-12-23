<?php

declare(strict_types=1);

namespace App\Support\Datos\Cache;

/**
 * Flushing by tag and the keys that depend on another.
 *
 * Part of App\Support\Datos\QueryCache (its constants and state): it only holds the methods.
 */
trait Etiquetas
{
    /**
     * @param list<string> $tags
     */
    public static function flush(array $tags = []): void
    {
        if (empty($tags)) {
            self::$cache = [];
            self::$tags = [];
            return;
        }

        $keysToDelete = [];
        foreach ($tags as $tag) {
            if (isset(self::$tags[$tag])) {
                $keysToDelete = array_merge($keysToDelete, self::$tags[$tag]);
                unset(self::$tags[$tag]);
            }
        }

        foreach (array_unique($keysToDelete) as $key) {
            unset(self::$cache[$key]);
        }
    }

    public static function addDependency(string $key, string $dependency): void
    {
        if (!isset(self::$dependencies[$key])) {
            self::$dependencies[$key] = [];
        }
        self::$dependencies[$key][] = $dependency;
    }

    public static function invalidateDependencies(string $key): void
    {
        if (isset(self::$dependencies[$key])) {
            foreach (self::$dependencies[$key] as $dependent) {
                self::forget($dependent);
            }
        }

        foreach (self::$dependencies as $depKey => $deps) {
            if (in_array($key, $deps, true)) {
                self::forget($depKey);
            }
        }
    }
}
