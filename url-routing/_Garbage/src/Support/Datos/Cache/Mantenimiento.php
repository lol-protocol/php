<?php

declare(strict_types=1);

namespace App\Support\Datos\Cache;

/**
 * Statistics, cleaning the expired entries and the size.
 *
 * Part of App\Support\Datos\QueryCache (its constants and state): it only holds the methods.
 */
trait Mantenimiento
{
    /**
     * @return array<string, int|float>
     */
    public static function getStats(): array
    {
        $totalItems = count(self::$cache);
        $totalSize = 0;
        $expiredCount = 0;

        foreach (self::$cache as $item) {
            $totalSize += strlen((string)json_encode($item['value']));
            if ($item['expiry'] <= time()) {
                $expiredCount++;
            }
        }

        return [
            'total_items' => $totalItems,
            'expired_items' => $expiredCount,
            'active_items' => $totalItems - $expiredCount,
            'total_size_kb' => round($totalSize / 1024, 2),
            'tags' => count(self::$tags),
            'dependencies' => count(self::$dependencies),
        ];
    }

    public static function cleanup(): void
    {
        $ahora = time();
        $keysToDelete = [];

        foreach (self::$cache as $key => $item) {
            if ($item['expiry'] <= $ahora) {
                $keysToDelete[] = $key;
            }
        }

        foreach ($keysToDelete as $key) {
            self::forget($key);
        }
    }

    public static function getSize(): int
    {
        return count(self::$cache);
    }
}
