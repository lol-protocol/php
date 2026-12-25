<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: lector (las carga pruebas/panel.php, que pone el servidor y las variables).

// 7. Lector: ve el panel, pero el servidor rechaza cualquier cambio aunque el formulario esté a mano.
$r = entrar('luis', 'clave-de-luis-456');
$luis = $r['cookies'];
$p = verPanel($luis);
comprobar('el lector ve su rol', str_contains($p, 'luis · lector'));
comprobar('los botones del lector están bloqueados', substr_count($p, ' disabled') >= 10);
$tokenLuis = csrf($p);
$p = actuar($luis, $tokenLuis, 'cambiar', ['ref' => 'gen.mascotas:gatitos', 'valor' => '1']);
comprobar('un lector que fuerza el envío no cambia nada (lo dice el servidor)',
    aviso($p) === 'Tu rol (lector) no permite cambiar nada.');
comprobar('el estado sigue igual tras el intento del lector', guardado('gen.mascotas:gatitos') === false);

$p = actuar($luis, $tokenLuis, 'escena', ['escena' => 'silencio']);
comprobar('un lector no aplica escenas (lo dice el servidor)', str_contains(aviso($p), 'no permite cambiar nada'));
comprobar('y el estado sigue igual', (guardado('gen.mascotas') ?? true) === true);
