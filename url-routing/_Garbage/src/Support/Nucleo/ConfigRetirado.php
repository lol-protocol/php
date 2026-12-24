<?php

declare(strict_types=1);

namespace App\Support\Nucleo;

/** Config::getArray(): nadie la llamaba fuera de su prueba. */
trait RetiradoDeConfig
{
    /**
     * @param array<array-key, mixed> $default
     * @return array<array-key, mixed>
     */
    public static function getArray(string $key, array $default = []): array
    {
        $value = self::get($key, null);
        if ($value === null) {
            return $default;
        }
        if (is_array($value)) {
            return $value;
        }
        return self::lista((string)$value);
    }
}
