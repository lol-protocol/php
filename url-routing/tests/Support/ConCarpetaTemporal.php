<?php

declare(strict_types=1);

namespace Tests\Support;

/** Una carpeta de trabajo propia de cada prueba, que se borra al terminar. */
trait ConCarpetaTemporal
{
    protected string $dir;

    /** Va en setUp(). Solo elige el nombre: muchas pruebas comprueban que el código crea la carpeta. */
    protected function elegirCarpeta(string $prefijo): void
    {
        $this->dir = sys_get_temp_dir() . "/{$prefijo}-" . getmypid() . '-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }
}
