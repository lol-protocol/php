<?php

declare(strict_types=1);

namespace Marcalibros;

/** Tamaños de php.ini (memory_limit, post_max_size, upload_max_filesize). */
final class IniSize
{
    private const UNITS = ['' => 1, 'K' => 1024, 'M' => 1_048_576, 'G' => 1_073_741_824];

    /** Convierte un valor como "8M" o "512K" a bytes. 0 significa sin límite (también para "-1", vacío o ilegible). */
    public static function toBytes(string $value): int
    {
        if (preg_match('/^(\d+)\s*([KMG]?)\z/i', trim($value), $m) !== 1) {
            return 0;
        }
        return (int) $m[1] * self::UNITS[strtoupper($m[2])];
    }

    /** El valor en bytes de una directiva; 0 si no tiene límite o no existe. */
    public static function read(string $directive): int
    {
        return self::toBytes((string) ini_get($directive));
    }
}
