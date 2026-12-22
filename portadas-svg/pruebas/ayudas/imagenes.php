<?php

declare(strict_types=1);

/** Imágenes de prueba. */

/** Un PNG de 1×1, para probar la incrustación sin depender de ningún archivo del repositorio. */
function pngDePrueba(string $ruta): string
{
    return escribirArchivo($ruta, (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true));
}
