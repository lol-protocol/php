<?php
// Los mensajes de la consola: normal, aviso y error (que sale).

trait Mensajes
{
    private function log(string $mensaje): void
    {
        echo '[' . date('H:i:s') . "] $mensaje\n";
    }

    private function warn(string $mensaje): void
    {
        echo "\033[33m[" . date('H:i:s') . "] $mensaje\033[0m\n";
    }

    private function error(string $mensaje, int $codigo = 1): never
    {
        echo "\033[31m[" . date('H:i:s') . "] ERROR: $mensaje\033[0m\n";
        exit($codigo);
    }
}
