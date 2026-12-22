<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: bloqueo (las carga pruebas/panel.php, que pone el servidor y las variables).

use LolProtocol\Interruptores\Usuarios;

// 8. Bloqueo: cinco claves malas seguidas bloquean; ni la buena entra hasta que pase el tiempo.
for ($k = 0; $k < Usuarios::MAX_FALLOS; $k++) {
    pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => 'luis', 'clave' => 'mala-clave-larga']);
}
$r = pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => 'luis', 'clave' => 'clave-de-luis-456']);
$p = pedir($base, 'GET', $r['cookies']);
comprobar('tras cinco fallos, el aviso es el mismo que con una clave mala (no revela el bloqueo)', aviso($p['cuerpo']) === 'Usuario o clave incorrectos.');
$r = pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => 'fantasma-sin-cuenta', 'clave' => 'mala-clave-larga']);
$pf = pedir($base, 'GET', $r['cookies']);
comprobar('un usuario que no existe recibe exactamente el mismo aviso', aviso($pf['cuerpo']) === aviso($p['cuerpo']));
comprobar('y no entra ni con la clave buena', !str_contains($p['cuerpo'], 'luis · lector'));
