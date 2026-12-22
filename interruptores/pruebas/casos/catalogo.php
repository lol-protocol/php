<?php

declare(strict_types=1);

// Catálogo (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\UnknownInterruptor;


$i = $nuevo();
$funciones = $i->catalogo();
comprobar('hay 43 funciones de genealogía', count(array_filter($funciones, fn ($f) => $f['plataforma'] === 'genealogia')) === 43);
comprobar('hay 22 funciones de POS', count(array_filter($funciones, fn ($f) => $f['plataforma'] === 'pos')) === 22);
comprobar('hay 380 interruptores en total (65 funciones + 315 opciones)', $i->totalInterruptores() === 380);

$carpetasInexistentes = [];
foreach ($funciones as $id => $f) {
    if ($f['origen'] !== 'repo') {
        continue; // fuera_del_repo y pr_abierto no se comprueban aquí
    }
    foreach ($f['carpetas'] as $c) {
        if (!is_dir($repo . '/' . $c)) {
            $carpetasInexistentes[] = "$id → $c";
        }
    }
}
comprobar('cada carpeta de una función de origen «repo» existe', $carpetasInexistentes === [], implode('; ', $carpetasInexistentes));

// Sin ciclos de dependencia entre funciones.
$ciclo = false;
$visto = [];
$buscar = function (string $id, array $pila) use (&$buscar, &$visto, &$ciclo, $funciones): void {
    if (in_array($id, $pila, true)) {
        $ciclo = true;
        return;
    }
    if (isset($visto[$id])) {
        return;
    }
    $visto[$id] = true;
    foreach ($funciones[$id]['depende_de'] as $dep) {
        $buscar(explode(':', $dep, 2)[0], [...$pila, $id]);
    }
};
foreach (array_keys($funciones) as $id) {
    $buscar($id, []);
}
comprobar('no hay ciclos de dependencia', !$ciclo);

// Valores por defecto.
comprobar('gen.vistas arranca encendida', $i->activo('gen.vistas') === true);
comprobar('gen.vistas:circular arranca encendida', $i->activo('gen.vistas:circular') === true);
comprobar('pos.chat-libros arranca encendida (decisión de la persona)', $i->activo('pos.chat-libros') === true);
comprobar('pos.chat-libros:ia arranca apagada', $i->activo('pos.chat-libros:ia') === false);

// Refs que no existen.
comprobar('activo() con función inexistente lanza UnknownInterruptor', lanza(fn () => $i->activo('no.existe'), UnknownInterruptor::class));
comprobar('activo() con opción inexistente lanza UnknownInterruptor', lanza(fn () => $i->activo('gen.vistas:nope'), UnknownInterruptor::class));
