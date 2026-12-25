<?php

namespace Tests;

use PHPUnit\Framework\Attributes\After;

/** Carpetas temporales que se borran solas al terminar cada prueba. La usan también las pruebas de app/. */
trait CarpetaTemporal
{
    /** @var list<string> */
    private array $carpetasTemporales = [];

    protected function carpetaTemporal(string $nombre): string
    {
        $dir = sys_get_temp_dir() . "/marcalibros-$nombre-" . bin2hex(random_bytes(6));
        mkdir($dir, 0755, true);
        return $this->carpetasTemporales[] = $dir;
    }

    #[After]
    protected function borrarCarpetasTemporales(): void
    {
        array_map($this->borrarRuta(...), $this->carpetasTemporales);
        $this->carpetasTemporales = [];
    }

    /** Un enlace se borra sin seguirlo: algunas pruebas enlazan el catálogo real. */
    private function borrarRuta(string $ruta): void
    {
        if (is_link($ruta) || is_file($ruta)) {
            unlink($ruta);
            return;
        }
        if (!is_dir($ruta)) {
            return;
        }
        foreach (array_diff(scandir($ruta) ?: [], ['.', '..']) as $item) {
            $this->borrarRuta("$ruta/$item");
        }
        rmdir($ruta);
    }
}
