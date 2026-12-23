<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Nucleo\Config;

/** Config: getArray, el .env que llena lo que falta sin pisar el entorno real y la zona horaria fijada en UTC. */
final class ConfigEntornoTest extends PruebaDeConfig
{

    public function testGetArraySplitsCommaSeparatedString(): void
    {
        $key = $this->uniqueKey('array2');
        putenv("{$key}=a, b ,c");

        $this->assertSame(['a', 'b', 'c'], Config::getArray($key));
    }

    public function testGetArrayReturnsDefaultWhenUnset(): void
    {
        $key = $this->uniqueKey('array3');

        $this->assertSame(['x', 'y'], Config::getArray($key, ['x', 'y']));
    }

    public function testDotEnvFillsUnsetVariablesButRealEnvironmentWins(): void
    {
        $unset = $this->uniqueKey('fromfile');
        $set = $this->uniqueKey('fromenv');
        putenv("{$set}=real");

        $file = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($file, "# comment\n{$unset}=\"from file\"\n{$set}=from file\nDSN_{$unset}=pgsql:host=x;dbname=y\n");
        $this->envKeysToClean[] = "DSN_{$unset}";

        try {
            Config::load([], $file);
        } finally {
            unlink($file);
        }

        $this->assertSame('from file', getenv($unset), 'Quotes are stripped');
        $this->assertSame('real', getenv($set), 'An existing variable is never overwritten');
        $this->assertSame('pgsql:host=x;dbname=y', getenv("DSN_{$unset}"), 'Values may contain "="');
    }

    public function testTheTimeZoneIsPinnedToUtcUnlessAppTimezoneSaysOtherwise(): void
    {
        $antes = date_default_timezone_get();
        $this->envKeysToClean[] = 'APP_TIMEZONE';
        try {
            date_default_timezone_set('Pacific/Auckland');
            Config::load();
            $this->assertSame('UTC', date_default_timezone_get(), 'not left to each php.ini: web and cron must agree');

            putenv('APP_TIMEZONE=America/Santiago');
            Config::load();
            $this->assertSame('America/Santiago', date_default_timezone_get());

            putenv('APP_TIMEZONE=Mars/Olympus');
            Config::load();
            $this->assertSame('UTC', date_default_timezone_get(), 'a name that is not a zone falls back instead of breaking every request');
        } finally {
            date_default_timezone_set($antes);
        }
    }
}
