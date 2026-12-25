<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: bloqueo (las carga pruebas/panel.php, que pone el servidor y las variables).

use LolProtocol\Interruptores\Usuarios;

// 8. Bloqueo: cinco claves malas seguidas bloquean; ni la buena entra hasta que pase el tiempo.
for ($k = 0; $k < Usuarios::MAX_FALLOS; $k++) {
    entrar('luis', 'mala-clave-larga');
}
$r = entrar('luis', 'clave-de-luis-456');
$p = verPanel($r['cookies']);
comprobar('tras cinco fallos, el aviso es el mismo que con una clave mala (no revela el bloqueo)', aviso($p) === 'Usuario o clave incorrectos.');
$r = entrar('fantasma-sin-cuenta', 'mala-clave-larga');
$pf = verPanel($r['cookies']);
comprobar('un usuario que no existe recibe exactamente el mismo aviso', aviso($pf) === aviso($p));
comprobar('y no entra ni con la clave buena', !str_contains($p, 'luis · lector'));
