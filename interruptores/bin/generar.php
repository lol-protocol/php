<?php

declare(strict_types=1);

// Genera FUNCIONES.md desde catalogo.json.
//   php bin/generar.php              escribe FUNCIONES.md
//   php bin/generar.php --comprobar  falla (código 1) si FUNCIONES.md no está al día

require_once __DIR__ . '/../src/cargar-todo.php';

use LolProtocol\Interruptores\GeneradorFunciones;
use LolProtocol\Interruptores\Interruptores;

$raiz = dirname(__DIR__);
$comprobar = in_array('--comprobar', $argv, true);

$cat = new Interruptores($raiz . '/catalogo.json', $raiz . '/var/estado.json');
$crudo = json_decode((string) file_get_contents($raiz . '/catalogo.json'), true, 512, JSON_THROW_ON_ERROR);

$md = GeneradorFunciones::markdown($crudo, $cat->catalogo(), $cat->totalInterruptores());
$destino = $raiz . '/FUNCIONES.md';

if ($comprobar) {
    $actual = is_file($destino) ? (string) file_get_contents($destino) : '';
    if ($actual !== $md) {
        fwrite(STDERR, "FUNCIONES.md no está al día: corre `php interruptores/bin/generar.php`.\n");
        exit(1);
    }
    echo 'FUNCIONES.md al día (' . count($cat->catalogo()) . " funciones, {$cat->totalInterruptores()} interruptores).\n";
    exit(0);
}

file_put_contents($destino, $md);
echo 'Escrito FUNCIONES.md (' . count($cat->catalogo()) . " funciones, {$cat->totalInterruptores()} interruptores).\n";
