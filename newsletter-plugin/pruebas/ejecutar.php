<?php

declare(strict_types=1);

// Pruebas del comprobador de documentos. Uso: php pruebas/ejecutar.php (sin dependencias).
// Los casos viven en pruebas/casos/*.php; el apoyo (contador, documentos de ejemplo), en pruebas/apoyo.php.

require __DIR__ . '/../src/cargar.php';
require __DIR__ . '/apoyo.php';

foreach (glob(__DIR__ . '/casos/*.php') ?: [] as $caso) {
    require $caso;
}

$total = Contador::$total;
$fallos = Contador::$fallos;
echo $fallos === 0 ? "$total pruebas, todas bien.\n" : "$fallos de $total pruebas fallaron.\n";
exit($fallos === 0 ? 0 : 1);
