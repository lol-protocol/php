<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: sesion (las carga pruebas/panel.php, que pone el servidor y las variables).

// 9. Cerrar sesión: el panel vuelve al formulario y la sesión anterior ya no sirve.
pedir($base, 'POST', $ana, ['accion' => 'salir']);
$p = verPanel($ana);
comprobar('salir sin token CSRF no cierra la sesión', str_contains($p, 'Últimos cambios'));
$p = actuar($ana, $tokenAna, 'salir');
comprobar('cerrar sesión con token devuelve al formulario', str_contains($p, 'name="usuario"') && !str_contains($p, 'Últimos cambios'));

// 9b. Un cambio de rol surte efecto en la siguiente acción, sin volver a entrar.
$r = entrar('mario', 'clave-de-mario-321');
$mario = $r['cookies'];
$p = verPanel($mario);
$tokenMario = csrf($p);
comprobar('mario entra como editor', str_contains($p, 'mario · editor'));
$usr->cambiarRol('mario', 'lector');
$p = actuar($mario, $tokenMario, 'cambiar', ['ref' => 'gen.mascotas:perritos', 'valor' => '0']);
comprobar('bajar el rol surte efecto en la siguiente acción',
    str_contains($p, 'mario · lector') && aviso($p) === 'Tu rol (lector) no permite cambiar nada.');

// 9c. Un usuario borrado queda fuera en su siguiente petición.
$usr->borrar('mario');
$p = pedir($base, 'GET', $mario);
$p = verPanel($p['cookies'] !== [] ? $p['cookies'] : $mario);
comprobar('un usuario borrado queda fuera y se le avisa',
    aviso($p) === 'Tu usuario ya no existe.' && str_contains($p, 'name="usuario"'));

// 10. Inactividad: pasado el tiempo, la sesión caduca. (INTERRUPTORES_CADUCIDAD=6 en el servidor.)
$r = entrar('ana', 'clave-de-ana-123');
$ana2 = $r['cookies'];
$p = verPanel($ana2);
comprobar('ana vuelve a entrar para probar la caducidad', str_contains($p, 'ana · editor'));
sleep(8);
$p = pedir($base, 'GET', $ana2);
$p = verPanel($p['cookies'] !== [] ? $p['cookies'] : $ana2);
comprobar('pasada la inactividad la sesión caduca y se avisa',
    aviso($p) === 'Sesión caducada por inactividad. Entra de nuevo.');
