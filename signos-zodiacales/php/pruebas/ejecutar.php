<?php

declare(strict_types=1);

/**
 * Pruebas del port a PHP, sin Composer (necesitan la extensión mbstring). Uso, desde esta carpeta: php pruebas/ejecutar.php
 *
 * Casi todo lo comprueba contra datos/vectores.json, que genera generar.py con zodiaco.py: si PHP y Python
 * difieren en una sola de esas respuestas, falla. Aparte van los ejemplos del README y los casos de error.
 */

require __DIR__ . '/../src/Zodiaco.php';
require __DIR__ . '/apoyo.php';
require __DIR__ . '/vectores.php';
require __DIR__ . '/nucleo.php';
require __DIR__ . '/ejemplos.php';

if ($fallos !== []) {
    echo count($fallos) . " fallos de $comprobaciones comprobaciones:\n";
    foreach (array_slice($fallos, 0, 40) as $fallo) {
        echo "  $fallo\n";
    }
    if (count($fallos) > 40) {
        echo '  … y ' . (count($fallos) - 40) . " más\n";
    }
    exit(1);
}
echo "Bien: $comprobaciones comprobaciones.\n";
