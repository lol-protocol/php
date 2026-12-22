<?php

declare(strict_types=1);

/**
 * Pruebas del port a PHP, sin dependencias. Uso, desde esta carpeta: php pruebas/ejecutar.php
 *
 * Casi todo lo comprueba contra datos/vectores.json, que genera generar_tabla.py con consultas.py: si PHP y
 * Python difieren en una sola de esas respuestas, falla. Aparte van los casos de error y las comprobaciones de
 * que los vectores cubren lo que dicen cubrir.
 */

require __DIR__ . '/../src/Modelo.php';
require __DIR__ . '/../src/Mortalidad.php';

use MortalidadHistorica\Mortalidad;

require __DIR__ . '/apoyo.php';

$m = new Mortalidad();
$vectores = json_decode(file_get_contents(__DIR__ . '/../../datos/vectores.json'), true, 512, JSON_THROW_ON_ERROR);

foreach (['catalogos', 'esperanza', 'series', 'vecinos', 'edades', 'generales'] as $caso) {
    require __DIR__ . "/casos/$caso.php";
}

if ($fallos !== []) {
    fwrite(STDERR, count($fallos) . " fallos de $comprobaciones comprobaciones:\n  - " . implode("\n  - ", array_slice($fallos, 0, 40)) . "\n");
    exit(1);
}
echo "Todo bien: $comprobaciones comprobaciones.\n";
