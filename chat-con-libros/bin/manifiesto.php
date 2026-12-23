<?php
declare(strict_types=1);

/*
 * Genera o comprueba manifiesto.tsv, el inventario de lo que hay en esta carpeta, un renglón por archivo
 * (y uno por carpeta): qué hace, su lenguaje y versión mínima, sus líneas, su calidad y sus banderas.
 *
 *   php bin/manifiesto.php               escribe manifiesto.tsv
 *   php bin/manifiesto.php --comprobar   sale con 1 si lo guardado no coincide con lo que hay (la CI lo corre)
 *
 * Todo sale de los archivos salvo la columna «descripcion», que se escribe a mano: se conserva al regenerar, y un
 * archivo nuevo entra con la primera frase de su comentario de cabecera (se puede retocar). Las columnas, las
 * banderas y la nota de calidad están explicadas en README.md («Manifiesto»).
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Consola\Consola;
use ChatLibros\Manifiesto\TablaDelManifiesto;
use ChatLibros\Rutas;

foreach (array_slice($argv, 1) as $argumento) {
    if ($argumento !== '--comprobar') {
        Consola::fallar("Argumento desconocido: $argumento\nuso: php bin/manifiesto.php [--comprobar]", 2);
    }
}

$raiz = Rutas::raiz();
$guardado = $raiz . '/manifiesto.tsv';
$nuevo = TablaDelManifiesto::tabla($raiz, $guardado);

if (in_array('--comprobar', $argv, true)) {
    if (!is_file($guardado)) {
        Consola::fallar('Falta manifiesto.tsv: corre  php bin/manifiesto.php');
    }
    if (str_contains($nuevo, '(sin descripción)')) {
        Consola::fallar('Hay filas de manifiesto.tsv sin descripción: escríbela en la columna «descripcion» y corre  php bin/manifiesto.php');
    }
    if ($nuevo !== file_get_contents($guardado)) {
        Consola::fallar('manifiesto.tsv no está al día con los archivos: corre  php bin/manifiesto.php  y sube lo que cambie.');
    }
    $n = substr_count($nuevo, "\n") - 1;
    echo "manifiesto.tsv al día ({$n} filas).\n";
    exit(0);
}

Consola::escribir($guardado, $nuevo);
echo 'manifiesto.tsv escrito (' . (substr_count($nuevo, "\n") - 1) . " filas).\n";
