<?php

declare(strict_types=1);

/** El valor de «--nombre=valor» (puede ser vacío), o null si el argumento no es de esa opción. */
function valorDeOpcion(string $argumento, string $nombre): ?string
{
    $prefijo = "--$nombre=";
    return str_starts_with($argumento, $prefijo) ? substr($argumento, strlen($prefijo)) : null;
}
