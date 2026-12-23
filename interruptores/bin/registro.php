<?php

declare(strict_types=1);

// Muestra los últimos registros del panel, sin abrirlo.
//   php bin/registro.php cambios [n]    cambios de interruptores (por defecto 20)
//   php bin/registro.php accesos [n]    entradas, salidas, bloqueos y caducidades

require_once __DIR__ . '/../src/cargar-todo.php';

use LolProtocol\Interruptores\Archivos;
use LolProtocol\Interruptores\Consola;
use LolProtocol\Interruptores\RegistroJsonl;

$var = Archivos::carpetaVar();
$orden = $argv[1] ?? '';
$n = isset($argv[2]) ? (int) $argv[2] : 20;

if (!in_array($orden, ['cambios', 'accesos'], true) || $n <= 0) {
    Consola::uso('php bin/registro.php cambios|accesos [n]');
}

$archivo = $orden === 'cambios' ? 'cambios.jsonl' : 'accesos.jsonl';
$eventos = (new RegistroJsonl("$var/$archivo"))->ultimas($n);
if ($eventos === []) {
    echo "No hay registros de {$orden} todavía.\n";
    exit(0);
}

foreach ($eventos as $e) {
    if ($orden === 'cambios') {
        printf("%s  %-16s %-32s %s -> %s\n", $e['ts'] ?? '?', $e['quien'] ?? '?', $e['ref'] ?? '?',
            ($e['antes'] ?? false) ? 'encendido' : 'apagado', ($e['despues'] ?? false) ? 'encendido' : 'apagado');
    } else {
        printf("%s  %-16s %-16s %s\n", $e['ts'] ?? '?', $e['evento'] ?? '?', $e['usuario'] ?? '', $e['origen'] ?? '?');
    }
}
