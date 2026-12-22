<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: sesion (las carga pruebas/panel.php, que pone el servidor y las variables).

// 9. Cerrar sesión: el panel vuelve al formulario y la sesión anterior ya no sirve.
pedir($base, 'POST', $ana, ['accion' => 'salir']);
$p = pedir($base, 'GET', $ana);
comprobar('salir sin token CSRF no cierra la sesión', str_contains($p['cuerpo'], 'Últimos cambios'));
pedir($base, 'POST', $ana, ['accion' => 'salir', 'csrf' => $tokenAna]);
$p = pedir($base, 'GET', $ana);
comprobar('cerrar sesión con token devuelve al formulario', str_contains($p['cuerpo'], 'name="usuario"') && !str_contains($p['cuerpo'], 'Últimos cambios'));

// 9b. Un cambio de rol surte efecto en la siguiente acción, sin volver a entrar.
$r = pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => 'mario', 'clave' => 'clave-de-mario-321']);
$mario = $r['cookies'];
$p = pedir($base, 'GET', $mario);
$tokenMario = csrf($p['cuerpo']);
comprobar('mario entra como editor', str_contains($p['cuerpo'], 'mario · editor'));
$usr->cambiarRol('mario', 'lector');
pedir($base, 'POST', $mario, ['accion' => 'cambiar', 'csrf' => $tokenMario, 'ref' => 'gen.mascotas:perritos', 'valor' => '0']);
$p = pedir($base, 'GET', $mario);
comprobar('bajar el rol surte efecto en la siguiente acción',
    str_contains($p['cuerpo'], 'mario · lector') && aviso($p['cuerpo']) === 'Tu rol (lector) no permite cambiar nada.');

// 9c. Un usuario borrado queda fuera en su siguiente petición.
$usr->borrar('mario');
$p = pedir($base, 'GET', $mario);
$p = pedir($base, 'GET', $p['cookies'] !== [] ? $p['cookies'] : $mario);
comprobar('un usuario borrado queda fuera y se le avisa',
    aviso($p['cuerpo']) === 'Tu usuario ya no existe.' && str_contains($p['cuerpo'], 'name="usuario"'));

// 10. Inactividad: pasado el tiempo, la sesión caduca. (INTERRUPTORES_CADUCIDAD=6 en el servidor.)
$r = pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => 'ana', 'clave' => 'clave-de-ana-123']);
$ana2 = $r['cookies'];
$p = pedir($base, 'GET', $ana2);
comprobar('ana vuelve a entrar para probar la caducidad', str_contains($p['cuerpo'], 'ana · editor'));
sleep(8);
$p = pedir($base, 'GET', $ana2);
$p = pedir($base, 'GET', $p['cookies'] !== [] ? $p['cookies'] : $ana2);
comprobar('pasada la inactividad la sesión caduca y se avisa',
    aviso($p['cuerpo']) === 'Sesión caducada por inactividad. Entra de nuevo.');
