<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Nucleo\Config;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    /** @var string[] */
    private array $envKeysToClean = [];

    protected function tearDown(): void
    {
        foreach ($this->envKeysToClean as $key) {
            putenv($key);
        }
        $this->envKeysToClean = [];
    }

    private function uniqueKey(string $suffix): string
    {
        $key = 'TEST_CFG_' . strtoupper($suffix) . '_' . str_replace('.', '', uniqid());
        $this->envKeysToClean[] = $key;
        return $key;
    }

    public function testLoadFailsWhenEnvFileCannotBeRead(): void
    {
        // A directory stands in for an unreadable file (chmod does not stop root, who runs the CI containers).
        $dir = sys_get_temp_dir() . '/config-test-' . str_replace('.', '', uniqid());
        mkdir($dir);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage(basename($dir));
            Config::load([], $dir);
        } finally {
            rmdir($dir);
        }
    }

    public function testLoadErrorDoesNotRevealTheFullPath(): void
    {
        $dir = sys_get_temp_dir() . '/config-test-' . str_replace('.', '', uniqid());
        mkdir($dir);

        try {
            Config::load([], $dir);
            $this->fail('Se esperaba una excepción.');
        } catch (\RuntimeException $e) {
            $this->assertStringNotContainsString(sys_get_temp_dir(), $e->getMessage());
        } finally {
            rmdir($dir);
        }
    }

    public function testLoadIgnoresMissingEnvFile(): void
    {
        Config::load(['X' => '1'], sys_get_temp_dir() . '/no-existe-' . uniqid());

        $this->assertSame('1', Config::get('X'));
    }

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
