<?php

declare(strict_types=1);

namespace Tests\Support;

/** Una carpeta de trabajo para las pruebas de las copias (`origen/` y, si la prueba las hace, `copias/`), y una clave de age. */
trait ConCarpetaDeCopias
{
    protected string $dir;

    /** Va en setUp(). $prefijo es el de la carpeta temporal. */
    protected function crearCarpeta(string $prefijo): void
    {
        $this->dir = sys_get_temp_dir() . '/' . $prefijo . bin2hex(random_bytes(4));
        mkdir($this->dir . '/origen', 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/{,*/}{*,.parcial}', GLOB_BRACE) ?: [] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        foreach (['/copias', '/origen', ''] as $sub) {
            @rmdir($this->dir . $sub);
        }
    }

    /** @return array{string, string} [public key, path of the file holding the private one]; skips the test without age */
    protected function clavesAge(): array
    {
        if (trim((string)shell_exec('command -v age age-keygen 2>/dev/null')) === '') {
            $this->markTestSkipped('needs age and age-keygen on the PATH');
        }
        @mkdir($this->dir . '/origen', 0777, true);
        $privada = $this->dir . '/origen/clave.txt';
        shell_exec('age-keygen -o ' . escapeshellarg($privada) . ' 2>/dev/null');
        preg_match('/age1[a-z0-9]{58}/', (string)file_get_contents($privada), $m);
        $this->assertNotEmpty($m);

        return [$m[0], $privada];
    }
}
