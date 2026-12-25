<?php

declare(strict_types=1);

use ChatLibros\Texto\Lineas;

/**
 * @deprecated desde 2026-12: usar Lineas::delArchivo (o Lineas::filasDelArchivo para los TSV), que es lo mismo y lo comparten el código y los scripts.
 * @return list<string> las líneas de un archivo de pruebas, sin las vacías ni los comentarios
 */
function lineas_de(string $ruta): array
{
    return Lineas::delArchivo($ruta);
}
