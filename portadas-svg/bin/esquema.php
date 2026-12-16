<?php

declare(strict_types=1);

/**
 * Escribe el esquema JSON del libro en `datos/esquema/libro.schema.json`. Con `--comprobar` no escribe: sale con 1 si el
 * archivo guardado no está al día con los lectores (sus límites, plantillas y catálogos).
 */

require __DIR__ . '/../src/autocarga.php';

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Libro\EsquemaJson;

$esperado = EsquemaJson::texto();
$ruta = Rutas::esquema();

if (in_array('--comprobar', array_slice($argv, 1), true)) {
    if (@file_get_contents($ruta) === $esperado) {
        fwrite(STDOUT, "esquema al día.\n");
        exit(0);
    }
    fwrite(STDERR, "datos/esquema/libro.schema.json no está al día: corre `php bin/esquema.php` y súbelo.\n");
    exit(1);
}
file_put_contents($ruta, $esperado);
fwrite(STDOUT, "Escrito $ruta\n");
