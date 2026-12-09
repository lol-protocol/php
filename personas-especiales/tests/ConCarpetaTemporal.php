<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\Attributes\After;

/** Carpetas temporales para las pruebas del migrador, que se borran solas al terminar cada prueba. */
trait ConCarpetaTemporal
{
    /** @var list<string> */
    private array $carpetasTemporales = [];

    private function carpetaTemporal(string $prefijo): string
    {
        $carpeta = sys_get_temp_dir() . '/' . $prefijo . bin2hex(random_bytes(4));
        mkdir($carpeta);
        $this->carpetasTemporales[] = $carpeta;

        return $carpeta;
    }

    #[After]
    protected function borrarLasCarpetasTemporales(): void
    {
        foreach ($this->carpetasTemporales as $carpeta) {
            array_map('unlink', glob($carpeta . '/*') ?: []);
            @rmdir($carpeta);
        }
        $this->carpetasTemporales = [];
    }
}
