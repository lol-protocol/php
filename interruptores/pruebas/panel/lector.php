<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: lector (las carga pruebas/panel.php, que pone el servidor y las variables).

// 7. Lector: ve el panel, pero el servidor rechaza cualquier cambio aunque el formulario esté a mano.
$r = pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => 'luis', 'clave' => 'clave-de-luis-456']);
$luis = $r['cookies'];
$p = pedir($base, 'GET', $luis);
comprobar('el lector ve su rol', str_contains($p['cuerpo'], 'luis · lector'));
comprobar('los botones del lector están bloqueados', substr_count($p['cuerpo'], ' disabled') >= 10);
$tokenLuis = csrf($p['cuerpo']);
pedir($base, 'POST', $luis, ['accion' => 'cambiar', 'csrf' => $tokenLuis, 'ref' => 'gen.mascotas:gatitos', 'valor' => '1']);
$p = pedir($base, 'GET', $luis);
comprobar('un lector que fuerza el envío no cambia nada (lo dice el servidor)',
    aviso($p['cuerpo']) === 'Tu rol (lector) no permite cambiar nada.');
$estado = json_decode((string) @file_get_contents($var . '/estado.json'), true) ?: [];
comprobar('el estado sigue igual tras el intento del lector', ($estado['gen.mascotas:gatitos'] ?? null) === false);

pedir($base, 'POST', $luis, ['accion' => 'escena', 'csrf' => $tokenLuis, 'escena' => 'silencio']);
$p = pedir($base, 'GET', $luis);
comprobar('un lector no aplica escenas (lo dice el servidor)', str_contains(aviso($p['cuerpo']), 'no permite cambiar nada'));
$estado = json_decode((string) @file_get_contents($var . '/estado.json'), true) ?: [];
comprobar('y el estado sigue igual', ($estado['gen.mascotas'] ?? true) === true);
