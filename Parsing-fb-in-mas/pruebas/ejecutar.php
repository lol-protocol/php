<?php

declare(strict_types=1);

/**
 * Pruebas de Parsing-fb-in-mas, sin dependencias.
 *
 *   php pruebas/ejecutar.php              todas
 *   php pruebas/ejecutar.php wikidata     solo los temas cuyo archivo lleva ese texto en el nombre
 *
 * Las pruebas están en pruebas/temas/*.php (cada archivo devuelve un arreglo nombre => función) y las funciones que
 * comparten, en pruebas/ayudas/.
 */

require __DIR__ . '/../src/cargar.php';
foreach (glob(__DIR__ . '/ayudas/*.php') ?: [] as $ayuda) {
    require $ayuda;
}

$filtro = $argv[1] ?? '';
$temas = array_filter(glob(__DIR__ . '/temas/*.php') ?: [], static fn (string $tema): bool => $filtro === '' || str_contains(basename($tema, '.php'), $filtro));
if ($temas === []) {
    fwrite(STDERR, "Ningún tema de pruebas/temas/ lleva «{$filtro}» en el nombre.\n");
    exit(2);
}

foreach ($temas as $tema) {
    $pruebas = require $tema;
    if (!is_array($pruebas)) {
        throw new RuntimeException(basename($tema) . ' tiene que devolver un arreglo nombre => función.');
    }
    foreach ($pruebas as $nombre => $prueba) {
        if (!is_callable($prueba)) {
            throw new RuntimeException(basename($tema) . ": la prueba «{$nombre}» no es una función.");
        }
        try {
            $prueba();
        } catch (Throwable $e) {
            // Una prueba que revienta cuenta como fallo y no se lleva a las que siguen.
            igual(basename($tema) . " · {$nombre}: termina sin excepción", null, $e::class . ': ' . $e->getMessage() . ' en ' . basename($e->getFile()) . ':' . $e->getLine());
        }
    }
}

echo Cuenta::$total . ' comprobaciones, ' . Cuenta::$fallos . " fallos\n";
exit(Cuenta::$fallos > 0 ? 1 : 0);
