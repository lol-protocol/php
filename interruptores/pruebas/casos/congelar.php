<?php

declare(strict_types=1);

// Instantánea del estado (congelar) y rendimiento (la carga pruebas/ejecutar.php: comparte sus variables y funciones).


@unlink($estado);
$i = $nuevo();
$otroProceso = $nuevo(); // otra instancia hace de «otro proceso» que cambia el archivo
$i->congelar();
comprobar('congelado, se lee el estado de fábrica', $i->activo('gen.mascotas:gatitos') === true);
$otroProceso->cambiar('gen.mascotas:gatitos', false);
comprobar('congelado, un cambio de otro proceso no se ve', $i->activo('gen.mascotas:gatitos') === true);
$i->descongelar();
comprobar('al descongelar se ve', $i->activo('gen.mascotas:gatitos') === false);
$i->congelar();
$i->cambiar('gen.mascotas:perritos', false);
comprobar('cambiar() ve el estado real aunque estuviera congelado, y descongela',
    $i->activo('gen.mascotas:perritos') === false && $i->activo('gen.mascotas:gatitos') === false);
$otroProceso->cambiar('gen.mascotas:gatitos', true);
$otroProceso->cambiar('gen.mascotas:perritos', true);

// El panel calcula, para cada botón, lo que falta y lo que depende: con todos los interruptores debe ser rápido.
file_put_contents($estado, json_encode(['gen.mascotas:gatitos' => false]));
$rapido = $nuevo();
$rapido->congelar();
$inicio = microtime(true);
foreach (array_keys($rapido->interruptores()) as $ref) {
    $rapido->faltanParaEncender($ref);
    $rapido->dependientesActivos($ref);
}
$segundos = microtime(true) - $inicio;
comprobar('calcular las dependencias de todos los botones tarda menos de 3 s', $segundos < 3.0, sprintf('%.2f s', $segundos));
