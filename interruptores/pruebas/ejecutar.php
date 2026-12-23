<?php

declare(strict_types=1);

// Pruebas de interruptores/. Sin framework: php pruebas/ejecutar.php
// Cada tema vive en pruebas/casos/ y se carga aquí, en este orden: todos comparten estas variables y funciones.

require_once __DIR__ . '/../src/cargar-todo.php';

use LolProtocol\Interruptores\Interruptores;

$raiz = dirname(__DIR__);
$repo = dirname($raiz);
$fallos = 0;
$pasadas = 0;

function comprobar(string $nombre, bool $ok, string $detalle = ''): void
{
    global $fallos, $pasadas;
    if ($ok) {
        $pasadas++;
        return;
    }
    $fallos++;
    echo "FALLA: $nombre" . ($detalle !== '' ? " ($detalle)" : '') . "\n";
}

function lanza(callable $f, string $clase): bool
{
    try {
        $f();
    } catch (\Throwable $e) {
        return $e instanceof $clase;
    }
    return false;
}

/** Apaga $ref después de apagar, primero, todo lo que depende de ella. */
function apagarEnCascada(Interruptores $i, string $ref): void
{
    foreach ($i->dependientesActivos($ref) as $dep) {
        apagarEnCascada($i, $dep);
    }
    $i->cambiar($ref, false);
}

// Estado en una carpeta temporal, para no tocar var/ del repo.
$tmp = sys_get_temp_dir() . '/interruptores-' . bin2hex(random_bytes(4));
mkdir($tmp, 0775, true);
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

// Limpieza de la carpeta temporal.
foreach (glob($tmp . '/*') ?: [] as $archivo) {
    @unlink($archivo);
}
@rmdir($tmp);

echo "$pasadas pruebas pasaron, $fallos fallaron.\n";
exit($fallos === 0 ? 0 : 1);
