<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Nucleo\Config;

/** Config: get, entero y booleano, con su valor por defecto y la preferencia del entorno sobre los valores dados. */
final class ConfigValoresTest extends PruebaDeConfig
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

        $this->assertSame(42, Config::entero($key));
    }

    public function testGetIntFallsBackOnNonNumeric(): void
    {
        $key = $this->uniqueKey('badint');
        putenv("{$key}=not-a-number");

        $this->assertSame(7, Config::entero($key, 7));
    }

    public function testGetBoolRecognisesTruthyStrings(): void
    {
        $key = $this->uniqueKey('bool');

        putenv("{$key}=true");
        $this->assertTrue(Config::booleano($key));

        putenv("{$key}=1");
        $this->assertTrue(Config::booleano($key));

        putenv("{$key}=yes");
        $this->assertTrue(Config::booleano($key));

        putenv("{$key}=false");
        $this->assertFalse(Config::booleano($key));
    }
}
