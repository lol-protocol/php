<?php

declare(strict_types=1);

/** Lo que comparten los scripts de bin/ con la línea de comandos: leer opciones y avisar de un error. */

/** El valor de «--nombre=valor» (puede ser vacío), o null si el argumento no es de esa opción. */
function valorDeOpcion(string $argumento, string $nombre): ?string
{
    $prefijo = "--$nombre=";
    return str_starts_with($argumento, $prefijo) ? substr($argumento, strlen($prefijo)) : null;
}

/** Escribe «ERROR  mensaje» en la salida de errores. Los scripts devuelven después su código de salida. */
function avisarError(string $mensaje): void
{
    fwrite(STDERR, "ERROR  $mensaje\n");
}
