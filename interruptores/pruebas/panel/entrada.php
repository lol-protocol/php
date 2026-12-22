<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: entrada (las carga pruebas/panel.php, que pone el servidor y las variables).

// 1. Sin sesión, la página es el formulario de entrada.
$r = pedir($base);
comprobar('sin sesión se ve el formulario de entrada', $r['estado'] === 200 && str_contains($r['cuerpo'], 'name="usuario"'));

// 2. Clave mala: mensaje genérico (no revela si el usuario existe).
$r = pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => 'ana', 'clave' => 'mala-clave-larga']);
$c = $r['cookies'];
$r2 = pedir($base, 'GET', $c);
comprobar('clave mala: aviso genérico', aviso($r2['cuerpo']) === 'Usuario o clave incorrectos.');
$r = pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => 'nadie', 'clave' => 'mala-clave-larga']);
$r2 = pedir($base, 'GET', $r['cookies']);
comprobar('usuario que no existe: el mismo aviso genérico', aviso($r2['cuerpo']) === 'Usuario o clave incorrectos.');

// 3. Editor entra; el panel muestra su rol y el registro de cambios.
$r = pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => 'ana', 'clave' => 'clave-de-ana-123']);
$ana = $r['cookies'];
comprobar('la entrada correcta redirige', $r['estado'] === 302 && $ana !== []);
$p = pedir($base, 'GET', $ana);
comprobar('el editor ve su nombre y su rol', str_contains($p['cuerpo'], 'ana · editor'));
comprobar('el editor ve el registro de cambios', str_contains($p['cuerpo'], 'Últimos cambios'));
$tokenAna = csrf($p['cuerpo']);
comprobar('el editor tiene token CSRF', strlen($tokenAna) === 32);
