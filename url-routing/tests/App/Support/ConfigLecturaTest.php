<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Nucleo\Config;
use Tests\Support\PruebaDeConfig;

/**
 * Config: reading a value as text, number, boolean or list, with its defaults.
 */
class ConfigLecturaTest extends PruebaDeConfig
{
    public function testGetReturnsDefaultWhenUnset(): void
    {
        Config::load([]);
        $key = $this->uniqueKey('missing');

        $this->assertSame('fallback', Config::get($key, 'fallback'));
    }

    public function testGetPrefersDefaultsArrayOverBareDefault(): void
    {
        $key = $this->uniqueKey('array');
        Config::load([$key => 'from-defaults']);

        $this->assertSame('from-defaults', Config::get($key, 'fallback'));
    }

    public function testGetPrefersEnvironmentOverDefaultsArray(): void
    {
        $key = $this->uniqueKey('env');
        Config::load([$key => 'from-defaults']);
        putenv("{$key}=from-env");

        $this->assertSame('from-env', Config::get($key));
    }

    public function testGetIntCastsNumericStrings(): void
    {
        $key = $this->uniqueKey('int');
        putenv("{$key}=42");

        $this->assertSame(42, Config::getInt($key));
    }

    public function testGetIntFallsBackOnNonNumeric(): void
    {
        $key = $this->uniqueKey('badint');
        putenv("{$key}=not-a-number");

        $this->assertSame(7, Config::getInt($key, 7));
    }

    public function testGetBoolRecognisesTruthyStrings(): void
    {
        $key = $this->uniqueKey('bool');

        putenv("{$key}=true");
        $this->assertTrue(Config::getBool($key));

        putenv("{$key}=1");
        $this->assertTrue(Config::getBool($key));

        putenv("{$key}=yes");
        $this->assertTrue(Config::getBool($key));

        putenv("{$key}=false");
        $this->assertFalse(Config::getBool($key));
    }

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
}
