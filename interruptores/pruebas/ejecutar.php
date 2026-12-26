<?php

declare(strict_types=1);

// Pruebas de interruptores/. Sin framework: php pruebas/ejecutar.php
// Cada tema vive en pruebas/casos/ y se carga aquí, en este orden: todos comparten estas variables y funciones.

require_once __DIR__ . '/../src/cargar-todo.php';
require_once __DIR__ . '/ayudas.php';

use LolProtocol\Interruptores\DependenciaRota;
use LolProtocol\Interruptores\Interruptores;

$raiz = dirname(__DIR__);
$repo = dirname($raiz);
$fallos = 0;
$pasadas = 0;

function lanza(callable $f, string $clase): bool
{
    try {
        $f();
    } catch (\Throwable $e) {
        return $e instanceof $clase;
    }
    return false;
}

/** ¿Se niega a poner $ref en $valor porque rompería una dependencia? */
function seNiega(Interruptores $i, string $ref, bool $valor): bool
{
    return lanza(fn () => $i->cambiar($ref, $valor), DependenciaRota::class);
}

/** Apaga $ref después de apagar, primero, todo lo que depende de ella. */
function apagarEnCascada(Interruptores $i, string $ref): void
{
    foreach ($i->dependientesActivos($ref) as $dep) {
        apagarEnCascada($i, $dep);
    }
    $i->cambiar($ref, false);
}

$tmp = crearTemporal('interruptores');
$cat = $raiz . '/catalogo.json';
$estado = $tmp . '/estado.json';
$nuevo = fn (): Interruptores => new Interruptores($cat, $estado);

foreach ([
    'catalogo',
    'opciones',
    'dependencias',
    'persistencia',
    'catalogo-roto',
    'funciones-md',
    'registro-de-cambios',
    'usuarios',
    'requisitos',
    'registro-jsonl',
    'ip',
    'bloqueo',
    'politica-al-apagar',
    'privacidad',
    'dependencia-de-opcion',
    'bin-estado',
    'congelar',
    'aplicar',
    'escenas',
    'programados',
    'archivos',
] as $caso) {
    require __DIR__ . "/casos/{$caso}.php";
}

borrarTemporal($tmp);

echo "$pasadas pruebas pasaron, $fallos fallaron.\n";
exit($fallos === 0 ? 0 : 1);
