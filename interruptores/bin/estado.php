<?php

declare(strict_types=1);

// Vuelca el estado efectivo de todos los interruptores en JSON, para que una aplicación en cualquier lenguaje lo lea
// sin reimplementar las reglas (ver CONTRATO.md).
//   php bin/estado.php                      lo imprime
//   php bin/estado.php --salida=ruta.json   lo escribe de forma atómica (p. ej. desde un cron o tras cada cambio)

require_once __DIR__ . '/../src/todo.php';

use LolProtocol\Interruptores\Archivos;
use LolProtocol\Interruptores\Consola;
use LolProtocol\Interruptores\Interruptores;

$raiz = dirname(__DIR__);
$var = Archivos::carpetaVar();
$salida = null;
foreach (array_slice($argv, 1) as $argumento) {
    if (str_starts_with($argumento, '--salida=')) {
        $salida = substr($argumento, strlen('--salida='));
    } else {
        Consola::uso('php bin/estado.php [--salida=ruta.json]');
    }
}

try {
    $cat = new Interruptores($raiz . '/catalogo.json', $var . '/estado.json');
    $cat->congelar();
    $refs = [];
    foreach (array_keys($cat->interruptores()) as $ref) {
        $refs[$ref] = ['activo' => $cat->activo($ref), 'al_apagar' => $cat->alApagar($ref)];
    }
    $json = Archivos::json(['version' => 1, 'generado' => gmdate('Y-m-d\TH:i:s\Z'), 'interruptores' => $refs]);
} catch (Throwable $e) {
    Consola::fallar($e);
}

if ($salida === null) {
    echo $json;
    exit(0);
}
try {
    Archivos::escribirAtomico($salida, $json, 0644); // la aplicación que lo lee puede ser de otro usuario
} catch (Throwable) {
    Consola::fallar("no se pudo escribir $salida");
}
echo "Escrito $salida (" . count($refs) . " interruptores).\n";
