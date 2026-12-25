<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Nucleo\Config;

/** Las dos pruebas de Config::getArray(), retirada junto con el método (ver _Garbage/src/Support/Nucleo/ConfigRetirado.php). */
final class ConfigGetArrayTest extends PruebaDeConfig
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
}
