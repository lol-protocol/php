<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: entrada (las carga pruebas/panel.php, que pone el servidor y las variables).

// 1. Sin sesión, la página es el formulario de entrada.
$r = pedir($base);
comprobar('sin sesión se ve el formulario de entrada', $r['estado'] === 200 && str_contains($r['cuerpo'], 'name="usuario"'));

// 2. Clave mala: mensaje genérico (no revela si el usuario existe).
$r = entrar('ana', 'mala-clave-larga');
$c = $r['cookies'];
$r2 = verPanel($c);
comprobar('clave mala: aviso genérico', aviso($r2) === 'Usuario o clave incorrectos.');
$r = entrar('nadie', 'mala-clave-larga');
$r2 = verPanel($r['cookies']);
comprobar('usuario que no existe: el mismo aviso genérico', aviso($r2) === 'Usuario o clave incorrectos.');

// 3. Editor entra; el panel muestra su rol y el registro de cambios.
$r = entrar('ana', 'clave-de-ana-123');
$ana = $r['cookies'];
comprobar('la entrada correcta redirige', $r['estado'] === 302 && $ana !== []);
$p = verPanel($ana);
comprobar('el editor ve su nombre y su rol', str_contains($p, 'ana · editor'));
comprobar('el editor ve el registro de cambios', str_contains($p, 'Últimos cambios'));
$tokenAna = csrf($p);
comprobar('el editor tiene token CSRF', strlen($tokenAna) === 32);
