<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: cambios (las carga pruebas/panel.php, que pone el servidor y las variables).

// 4. Un editor sí cambia algo, y queda anotado con su nombre.
$r = pedir($base, 'POST', $ana, ['accion' => 'cambiar', 'csrf' => $tokenAna, 'ref' => 'gen.mascotas:gatitos', 'valor' => '0']);
$p = pedir($base, 'GET', $ana);
comprobar('el editor apaga un interruptor', aviso($p['cuerpo']) === 'Apagado: gen.mascotas:gatitos.');
$estado = json_decode((string) @file_get_contents($var . '/estado.json'), true) ?: [];
comprobar('el cambio queda en el estado', ($estado['gen.mascotas:gatitos'] ?? null) === false);
comprobar('el cambio queda en el registro con su nombre',
    str_contains((string) @file_get_contents($var . '/cambios.jsonl'), '"quien":"ana"'));

// 5. Una dependencia rota se rechaza y se explica.
pedir($base, 'POST', $ana, ['accion' => 'cambiar', 'csrf' => $tokenAna, 'ref' => 'gen.filtro:textos', 'valor' => '0']);
$p = pedir($base, 'GET', $ana);
comprobar('apagar el filtro de textos se rechaza y dice qué lo necesita',
    str_contains(aviso($p['cuerpo']), 'no se puede apagar mientras estén encendidas'));

// 6. CSRF: un token falso no cambia nada.
pedir($base, 'POST', $ana, ['accion' => 'cambiar', 'csrf' => 'falso', 'ref' => 'gen.mascotas:gatitos', 'valor' => '1']);
$p = pedir($base, 'GET', $ana);
comprobar('un token CSRF falso se rechaza', aviso($p['cuerpo']) === 'La sesión venció: vuelve a intentarlo.');
$estado = json_decode((string) @file_get_contents($var . '/estado.json'), true) ?: [];
comprobar('y el estado no cambia', ($estado['gen.mascotas:gatitos'] ?? null) === false);
