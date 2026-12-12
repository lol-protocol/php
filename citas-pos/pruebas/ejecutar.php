<?php

declare(strict_types=1);

/**
 * Pruebas de citas-pos, sin dependencias. Uso: php citas-pos/pruebas/ejecutar.php
 *
 * Corren los scripts de bin/ como procesos aparte. Los que leen datos/ de su propia carpeta se prueban sobre una
 * copia temporal del proyecto, para poder romper los datos sin tocar los reales. Los validadores de citas y de
 * revisiones aceptan la ruta del archivo, así que se prueban con archivos temporales.
 *
 *   pruebas/ayudas/  lo que comparten los casos (afirmaciones, carpetas temporales, datos de prueba)
 *   pruebas/casos/   un archivo por tema; cada uno agrega sus pruebas al arreglo $pruebas
 */

require_once __DIR__ . '/ayudas/base.php';
require_once __DIR__ . '/ayudas/datos.php';

$pruebas = [];
foreach (glob(__DIR__ . '/casos/*.php') ?: [] as $archivoDeCasos) {
    require $archivoDeCasos;
}

$fallidas = 0;
foreach ($pruebas as $nombre => $cuerpo) {
    try {
        $cuerpo();
        echo "ok     $nombre\n";
    } catch (Throwable $error) {
        $fallidas++;
        echo "FALLO  $nombre\n       " . $error->getMessage() . "\n";
    }
}

echo count($pruebas) - $fallidas . ' de ' . count($pruebas) . " pruebas pasan.\n";
exit($fallidas === 0 ? 0 : 1);
