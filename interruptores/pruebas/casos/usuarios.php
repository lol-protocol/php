<?php

declare(strict_types=1);

// Usuarios (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\Interruptores;
use LolProtocol\Interruptores\Usuarios;


$uf = $tmp . '/usuarios.json';
$ahora = 1000000;
$reloj = function () use (&$ahora): int {
    return $ahora;
};
$usr = new Usuarios($uf, $reloj);
comprobar('sin archivo no hay usuarios', !$usr->hay());
comprobar('un nombre con mayúsculas o espacios se rechaza',
    lanza(fn () => $usr->crear('A B', 'editor', 'clave-muy-larga-1'), \InvalidArgumentException::class));
comprobar('un rol desconocido se rechaza', lanza(fn () => $usr->crear('ana', 'admin', 'clave-muy-larga-1'), \InvalidArgumentException::class));
comprobar('una clave corta se rechaza', lanza(fn () => $usr->crear('ana', 'editor', 'corta'), \InvalidArgumentException::class));
comprobar('una clave de más de 72 bytes se rechaza', lanza(fn () => $usr->crear('ana', 'editor', str_repeat('x', 73)), \InvalidArgumentException::class));
$usr->crear('ana', 'editor', 'clave-de-ana-123');
$usr->crear('luis', 'lector', 'clave-de-luis-456');
comprobar('usuarios.json y su .lock solo los lee el dueño (0600)', decoct(fileperms($uf) & 0777) === '600' && decoct(fileperms($uf . '.lock') & 0777) === '600');
$dp = $tmp . '/permisos/var';
$ip = new Interruptores($cat, $dp . '/estado.json');
$ip->cambiar('gen.vistas', false, 'ana');
$otros = true;
foreach (glob($dp . '/*') ?: [] as $f) {
    $otros = $otros && (fileperms($f) & 0007) === 0;
}
comprobar('var/ y lo que se escribe ahí no lo lee ni lo escribe «otros»', $otros && (fileperms($dp) & 0007) === 0 && is_file($dp . '/estado.json') && is_file($dp . '/cambios.jsonl'));
comprobar('crear un usuario que ya existe se rechaza', lanza(fn () => $usr->crear('ana', 'lector', 'otra-clave-larga-1'), \RuntimeException::class));
comprobar('listar no muestra hashes', !str_contains(json_encode($usr->listar()), 'hash') && array_keys($usr->listar()) === ['ana', 'luis']);
comprobar('la clave no queda en claro en el archivo', !str_contains((string) file_get_contents($uf), 'clave-de-ana-123'));
comprobar('verificar con la clave buena devuelve nombre y rol', $usr->verificar('ana', 'clave-de-ana-123') === ['nombre' => 'ana', 'rol' => 'editor']);
comprobar('verificar con una clave mala devuelve null', $usr->verificar('ana', 'mala-clave-larga') === null);
comprobar('un usuario que no existe devuelve null', $usr->verificar('nadie', 'clave-de-ana-123') === null);

for ($k = 0; $k < Usuarios::MAX_FALLOS; $k++) {
    $usr->verificar('ana', 'mala-clave-larga');
}
comprobar('tras MAX_FALLOS claves malas seguidas, el usuario queda bloqueado', $usr->bloqueado('ana'));
comprobar('bloqueado, ni la clave buena entra', $usr->verificar('ana', 'clave-de-ana-123') === null);
$ahora += Usuarios::BLOQUEO_SEGUNDOS + 1;
comprobar('pasado el bloqueo, vuelve a entrar', !$usr->bloqueado('ana') && $usr->verificar('ana', 'clave-de-ana-123') !== null);

comprobar('no se puede bajar al único editor', lanza(fn () => $usr->cambiarRol('ana', 'lector'), \RuntimeException::class));
comprobar('no se puede borrar al único editor', lanza(fn () => $usr->borrar('ana'), \RuntimeException::class));
$usr->crear('eva', 'editor', 'clave-de-eva-789');
$usr->cambiarRol('ana', 'lector');
comprobar('con otro editor, ana puede pasar a lector', $usr->listar()['ana']['rol'] === 'lector');
comprobar('ahora eva es el único editor y no se puede borrar', lanza(fn () => $usr->borrar('eva'), \RuntimeException::class));
$usr->cambiarRol('ana', 'editor');
$usr->borrar('eva');
comprobar('con dos editores sí se puede borrar uno', !isset($usr->listar()['eva']));

$usr->cambiarClave('luis', 'nueva-clave-luis-000');
comprobar('cambiar la clave: la nueva entra y la vieja no',
    $usr->verificar('luis', 'nueva-clave-luis-000') !== null && $usr->verificar('luis', 'clave-de-luis-456') === null);
