<?php

declare(strict_types=1);

// bin/estado.php: el estado efectivo para quien no es PHP (la carga pruebas/ejecutar.php: comparte sus variables y funciones).


$var = $tmp . '/estado-efectivo';
mkdir($var, 0775, true);
file_put_contents($var . '/estado.json', json_encode(['gen.vistas:abanico' => false, 'gen.mascotas' => false]));
$volcar = function (array $args) use ($raiz, $var): array {
    $orden = 'INTERRUPTORES_VAR=' . escapeshellarg($var) . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($raiz . '/bin/estado.php');
    foreach ($args as $a) {
        $orden .= ' ' . escapeshellarg($a);
    }
    exec($orden . ' 2>&1', $lineas, $codigo);
    return [$codigo, implode("\n", $lineas)];
};
[$codigo, $texto] = $volcar([]);
$vol = json_decode($texto, true);
comprobar('estado.php imprime JSON con versión y un interruptor por referencia', $codigo === 0 && ($vol['version'] ?? 0) === 1 && count($vol['interruptores']) === $i->totalInterruptores());
comprobar('una opción apagada sale inactiva', $vol['interruptores']['gen.vistas:abanico']['activo'] === false);
comprobar('una opción de una función apagada sale inactiva aunque su interruptor esté encendido', $vol['interruptores']['gen.mascotas:perritos']['activo'] === false);
comprobar('lo no tocado sale activo, con la política de su función', $vol['interruptores']['gen.pagos']['activo'] === true && $vol['interruptores']['gen.pagos']['al_apagar'] === 'no_disponible');
[$codigo] = $volcar(['--salida=' . $var . '/efectivo.json']);
comprobar('--salida escribe el archivo y no deja temporales', $codigo === 0 && is_file($var . '/efectivo.json') && glob($var . '/*.tmp') === []);
comprobar('una opción desconocida da código 2', $volcar(['--x'])[0] === 2);
