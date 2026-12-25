<?php

declare(strict_types=1);

namespace ChatLibros\Vectores;

use ChatLibros\Texto\Lineas;

/** Un método de GeneradorDeVectores. */
trait RetiradoDeGeneradorDeVectores
{
    /**
     * @deprecated desde 2026-12: es Lineas::delArchivo con otro nombre, y ya nadie la llama.
     * @return list<string> las líneas de un archivo de pruebas, sin las vacías ni los comentarios
     */
    public static function lineas(string $ruta): array
    {
        return Lineas::delArchivo($ruta);
    }
}
