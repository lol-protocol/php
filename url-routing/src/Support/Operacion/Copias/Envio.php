<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

/** Takes a copy off the server with the command the owner gives, one file at a time. */
final class Envio
{
    /**
     * Runs the owner's command. «{archivo}» in $comando is replaced by the path, already quoted for the shell. The command
     * is the owner's own (an option or the .env), never user input.
     *
     * @throws \RuntimeException when the command fails
     */
    public static function enviar(string $comando, string $archivo): void
    {
        if (!str_contains($comando, '{archivo}')) {
            throw new \InvalidArgumentException('El comando para enviar tiene que llevar «{archivo}».');
        }
        [$codigo, $error] = Procesos::correr(str_replace('{archivo}', escapeshellarg($archivo), $comando), null);
        if ($codigo !== 0) {
            throw new \RuntimeException('El comando para enviar la copia falló' . ($error !== '' ? ": {$error}" : '.'));
        }
    }
}
