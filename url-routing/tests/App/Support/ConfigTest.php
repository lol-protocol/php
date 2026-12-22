<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Nucleo\Config;

/** Config: cargar el .env falla si no se puede leer, sin revelar la ruta completa, y lo ausente se ignora. */
final class ConfigTest extends PruebaDeConfig
{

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
}
