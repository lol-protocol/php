<?php

declare(strict_types=1);

// Bloqueo por usuario y origen, con ventana (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\Usuarios;


$ahora2 = 2000000;
$reloj2 = function () use (&$ahora2): int {
    return $ahora2;
};
$uo = new Usuarios($tmp . '/uo.json', $reloj2);
$uo->crear('mara', 'editor', 'clave-de-mara-111');
$uo->crear('nora', 'editor', 'clave-de-nora-222');
for ($k = 0; $k < Usuarios::MAX_FALLOS; $k++) {
    $uo->verificar('mara', 'mala-clave-larga', '10.0.0.1');
}
comprobar('bloqueado desde el origen que falló', $uo->bloqueado('mara', '10.0.0.1'));
comprobar('otro origen sigue pudiendo entrar (no lo bloquea otro)', $uo->verificar('mara', 'clave-de-mara-111', '10.0.0.2') !== null);
comprobar('el origen bloqueado no entra ni con la clave buena', $uo->verificar('mara', 'clave-de-mara-111', '10.0.0.1') === null);

for ($k = 0; $k < Usuarios::MAX_FALLOS - 1; $k++) {
    $uo->verificar('nora', 'mala-clave-larga', '10.0.0.3');
}
$ahora2 += Usuarios::BLOQUEO_SEGUNDOS + 1;
$uo->verificar('nora', 'mala-clave-larga', '10.0.0.3');
comprobar('fallos fuera de la ventana no suman para el bloqueo', !$uo->bloqueado('nora', '10.0.0.3'));

comprobar('buscar devuelve el rol actual de un usuario', $uo->buscar('mara') === ['nombre' => 'mara', 'rol' => 'editor']);
comprobar('buscar de un usuario que ya no existe devuelve null', $uo->buscar('nadie') === null);
