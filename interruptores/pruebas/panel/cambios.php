<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: cambios (las carga pruebas/panel.php, que pone el servidor y las variables).

// 4. Un editor sí cambia algo, y queda anotado con su nombre.
$p = actuar($ana, $tokenAna, 'cambiar', ['ref' => 'gen.mascotas:gatitos', 'valor' => '0']);
comprobar('el editor apaga un interruptor', aviso($p) === 'Apagado: gen.mascotas:gatitos.');
comprobar('el cambio queda en el estado', guardado('gen.mascotas:gatitos') === false);
comprobar('el cambio queda en el registro con su nombre',
    str_contains((string) @file_get_contents($var . '/cambios.jsonl'), '"quien":"ana"'));

// 5. Una dependencia rota se rechaza y se explica.
$p = actuar($ana, $tokenAna, 'cambiar', ['ref' => 'gen.filtro:textos', 'valor' => '0']);
comprobar('apagar el filtro de textos se rechaza y dice qué lo necesita',
    str_contains(aviso($p), 'no se puede apagar mientras estén encendidas'));

// 6. CSRF: un token falso no cambia nada.
$p = actuar($ana, 'falso', 'cambiar', ['ref' => 'gen.mascotas:gatitos', 'valor' => '1']);
comprobar('un token CSRF falso se rechaza', aviso($p) === 'La sesión venció: vuelve a intentarlo.');
comprobar('y el estado no cambia', guardado('gen.mascotas:gatitos') === false);
