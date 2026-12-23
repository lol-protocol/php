<?php
declare(strict_types=1);

// Los mensajes de la consola: normal, aviso y error (que sale).

trait Messages
{
    private function log(string $message): void
    {
        echo '[' . date('H:i:s') . "] $message\n";
    }

    private function warn(string $message): void
    {
        echo "\033[33m[" . date('H:i:s') . "] $message\033[0m\n";
    }

    private function error(string $message, int $code = 1): never
    {
        echo "\033[31m[" . date('H:i:s') . "] ERROR: $message\033[0m\n";
        exit($code);
    }
}
