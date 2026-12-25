<?php

declare(strict_types=1);

// Genera FUNCIONES.md desde catalogo.json.
//   php bin/generar.php              escribe FUNCIONES.md
//   php bin/generar.php --comprobar  falla (código 1) si FUNCIONES.md no está al día

require_once __DIR__ . '/../src/cargar-todo.php';

use LolProtocol\Interruptores\Archivos;
use LolProtocol\Interruptores\GeneradorFunciones;
use LolProtocol\Interruptores\Interruptores;

$raiz = dirname(__DIR__);
$comprobar = in_array('--comprobar', $argv, true);

$interruptores = new Interruptores($raiz . '/catalogo.json', Archivos::carpetaVar() . '/estado.json');
$crudo = Archivos::leerJsonExigido($raiz . '/catalogo.json', 'el catálogo');

$md = GeneradorFunciones::markdown($crudo, $interruptores->catalogo(), $interruptores->totalInterruptores());
$destino = $raiz . '/FUNCIONES.md';

if ($comprobar) {
    $actual = is_file($destino) ? (string) file_get_contents($destino) : '';
    if ($actual !== $md) {
        fwrite(STDERR, "FUNCIONES.md no está al día: corre `php interruptores/bin/generar.php`.\n");
        exit(1);
    }
    echo 'FUNCIONES.md al día (' . count($interruptores->catalogo()) . " funciones, {$interruptores->totalInterruptores()} interruptores).\n";
    exit(0);
}

Archivos::escribirAtomico($destino, $md, Archivos::MODO_LEGIBLE);
echo 'Escrito FUNCIONES.md (' . count($interruptores->catalogo()) . " funciones, {$interruptores->totalInterruptores()} interruptores).\n";
