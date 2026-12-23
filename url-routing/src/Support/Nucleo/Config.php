<?php

declare(strict_types=1);

namespace App\Support\Nucleo;

class Config
{
    /** @var array<string, mixed> */
    private static array $config = [];

    /**
     * @param array<string, mixed> $defaults
     */
    public static function load(array $defaults = [], ?string $envFile = null): void
    {
        self::$config = $defaults;

        $envFile ??= Carpetas::env();
        if (file_exists($envFile)) {
            // An unreadable .env must stop the request: running without it silently drops OWNER_TOKEN and falls back
            // to an empty SQLite file under var/, which looks like a working site with no data.
            $lines = is_file($envFile) && is_readable($envFile)
                ? file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
                : false;
            if ($lines === false) {
                throw new \RuntimeException('No se pudo leer el archivo de configuración ' . basename($envFile) . ': revisa que sea un archivo y que PHP pueda leerlo.');
            }
            foreach ($lines as $line) {
                // A comment, a line without «=» or one whose name is not a variable's («=x») is not a setting.
                if (preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=(.*)$/', $line, $m) !== 1) {
                    continue;
                }
                [, $key, $value] = $m;
                // The real environment wins: .env only fills in what's unset.
                if (getenv($key) !== false) {
                    continue;
                }
                putenv($key . '=' . self::sinComillas(trim($value)));
            }
        }

        self::fijarZonaHoraria();
    }

    /**
     * A value of the .env without the quotes that wrap it. Only a pair that opens and closes it: a command that ends in
     * a quoted argument (COPIAS_ENVIAR=rsync {archivo} "host:/mis copias/") keeps its last quote.
     */
    private static function sinComillas(string $valor): string
    {
        return preg_match('/^(["\'])(.*)\1$/', $valor, $m) === 1 ? $m[2] : $valor;
    }

    /** The zone every date() and strtotime() of a process uses when none is configured. */
    public const ZONA_HORARIA = 'UTC';

    /**
     * Pins the time zone from APP_TIMEZONE (UTC by default), so the web server and the cron jobs read and write the
     * dates of the database in the same one. The columns are TIMESTAMP without a zone: written by PHP-FPM with one
     * php.ini and read by a CLI script with another, a pedido de retiro would look hours older or younger than it is
     * and the automatic hiding would fire early or late. Changing it on a site that already has rows moves their dates.
     */
    private static function fijarZonaHoraria(): void
    {
        $zona = (string)self::get('APP_TIMEZONE', self::ZONA_HORARIA);
        if (!in_array($zona, \DateTimeZone::listIdentifiers(), true)) {
            $zona = self::ZONA_HORARIA;
        }
        date_default_timezone_set($zona);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $env = getenv($key);
        if ($env !== false) {
            return $env;
        }
        return self::$config[$key] ?? $default;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $value = self::get($key, $default);
        return is_numeric($value) ? (int)$value : $default;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = strtolower((string)self::get($key, $default ? 'true' : 'false'));
        return $value === 'true' || $value === '1' || $value === 'yes';
    }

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

    /**
     * «a, b ,,c» → ['a', 'b', 'c']: the items of a comma-separated setting or option. An empty one («a,») is not an item.
     *
     * @return list<string>
     */
    public static function lista(string $texto): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $texto)), static fn(string $parte): bool => $parte !== ''));
    }
}
