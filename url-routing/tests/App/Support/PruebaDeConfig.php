<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Nucleo\Config;
use PHPUnit\Framework\TestCase;

/** Lo común de las pruebas de Config: las variables de entorno que se crean hay que borrarlas al terminar. */
abstract class PruebaDeConfig extends TestCase
{
    /** @var string[] */
    protected array $envKeysToClean = [];

    protected function tearDown(): void
    {
        foreach ($this->envKeysToClean as $key) {
            putenv($key);
        }
        $this->envKeysToClean = [];
    }

    protected function uniqueKey(string $suffix): string
    {
        $key = 'TEST_CFG_' . strtoupper($suffix) . '_' . str_replace('.', '', uniqid());
        $this->envKeysToClean[] = $key;
        return $key;
    }
}
