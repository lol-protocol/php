<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: escenas (las carga pruebas/panel.php, que pone el servidor y las variables).

// 6b. Escenas y cambios programados.
$p = verPanel($ana);
comprobar('el panel muestra las escenas y los cambios programados', str_contains($p, '<h2>Escenas</h2>') && str_contains($p, 'Cambios programados'));
$p = actuar($ana, $tokenAna, 'escena', ['escena' => 'emergencia']);
comprobar('una escena que pide confirmación no se aplica sin la casilla', str_contains(aviso($p), 'pide confirmación'));
comprobar('y no cambió nada', (guardado('gen.vistas') ?? true) === true);
$p = actuar($ana, $tokenAna, 'escena', ['escena' => 'silencio']);
comprobar('una escena sin confirmación se aplica y dice cuántos cambió', str_contains(aviso($p), 'Escena «Silencio comercial» aplicada'));
comprobar('y se ofrece deshacerla', str_contains($p, 'Deshacer la última escena'));
$p = actuar($ana, $tokenAna, 'deshacer');
comprobar('deshacer restaura', str_contains(aviso($p), 'Escena deshecha'));
actuar($ana, $tokenAna, 'escena', ['escena' => 'emergencia', 'confirmo' => '1']);
comprobar('con la casilla, la emergencia se aplica', (guardado('gen.vistas') ?? true) === false && (guardado('gen.privacidad') ?? true) === true);
actuar($ana, $tokenAna, 'deshacer');
$cuando = gmdate('Y-m-d\TH:i', time() + 3600);
$p = actuar($ana, $tokenAna, 'agendar', ['escena' => 'mantenimiento', 'cuando' => $cuando]);
comprobar('se programa una escena y queda en la lista', str_contains(aviso($p), 'Programada la escena «Mantenimiento»') && str_contains($p, 'pendiente'));
$p = actuar($ana, $tokenAna, 'agendar', ['escena' => 'mantenimiento', 'cuando' => 'mañana']);
comprobar('una fecha mal escrita se rechaza', str_contains(aviso($p), 'no es válida'));
$p = actuar($ana, $tokenAna, 'agendar', ['escena' => 'mantenimiento', 'cuando' => (date('Y') + 1) . '-02-31T10:00']);
comprobar('el 31 de febrero se rechaza, no pasa a marzo', str_contains(aviso($p), 'no es válida'));
comprobar('el aviso sale una sola vez, en un solo <main>', substr_count($p, '<main>') === 1 && substr_count($p, 'class="aviso"') === 1);
preg_match('/name="id" value="([0-9a-f]{8})"/', $p, $m);
$p = actuar($ana, $tokenAna, 'cancelar_programado', ['id' => $m[1] ?? 'x']);
comprobar('se cancela un cambio programado', str_contains(aviso($p), 'cancelado') && str_contains($p, 'cancelado'));
