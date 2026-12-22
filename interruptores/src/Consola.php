<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Lo que repiten los scripts de bin/: avisar del uso y salir con el código que corresponde (2 = mal uso, 1 = falló). */
final class Consola
{
    /** Escribe «Uso: …» en la salida de errores y sale con 2. */
    public static function uso(string $uso): never
    {
        fwrite(STDERR, "Uso: {$uso}\n");
        exit(2);
    }

    /** Escribe «Error: …» en la salida de errores y sale con 1. */
    public static function fallar(\Throwable|string $motivo): never
    {
        fwrite(STDERR, 'Error: ' . ($motivo instanceof \Throwable ? $motivo->getMessage() : $motivo) . "\n");
        exit(1);
    }
}
