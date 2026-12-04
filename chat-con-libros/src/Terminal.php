<?php
declare(strict_types=1);

namespace ChatLibros;

/** Lo que repetían los scripts de bin/ cada vez que algo salía mal: decirlo por la salida de errores y terminar. */
final class Terminal
{
    /** Escribe el mensaje en STDERR (con un solo salto de línea al final) y termina con ese código. */
    public static function fallar(string $mensaje, int $codigo = 1): never
    {
        fwrite(STDERR, rtrim($mensaje) . "\n");
        exit($codigo);
    }
}
