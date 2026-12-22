<?php

declare(strict_types=1);

// Pruebas del panel, por HTTP: accesos (las carga pruebas/panel.php, que pone el servidor y las variables).

// 10b. El registro de accesos: IP enmascarada, cada evento, y ninguna clave.
$log = (string) @file_get_contents($var . '/accesos.jsonl');
comprobar('el registro guarda la IP enmascarada y no la completa',
    str_contains($log, '"origen":"127.0.0.0"') && !str_contains($log, '127.0.0.1'));
foreach (['entrar', 'entrar_fallido', 'bloqueado', 'salir', 'caducada', 'usuario_borrado'] as $evento) {
    comprobar("el registro recoge «{$evento}»", str_contains($log, "\"evento\":\"{$evento}\""));
}
comprobar('el registro nunca guarda claves', !str_contains($log, 'clave-de-') && !str_contains($log, 'mala-clave-larga'));

// 11. Sin usuarios, el panel no entra.
rename($var . '/usuarios.json', $var . '/usuarios.json.aparte');
$p = pedir($base);
comprobar('sin usuarios, el panel responde 503 con la instrucción', $p['estado'] === 503 && str_contains($p['cuerpo'], 'bin/usuarios.php'));
