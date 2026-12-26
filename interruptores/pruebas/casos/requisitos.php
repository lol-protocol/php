<?php

declare(strict_types=1);

// Sin mbstring no se arranca. `php -n` quita las extensiones compartidas; si aquí mbstring va compilada dentro, carga normal.
$codigo = 'require ' . var_export($raiz . '/src/cargar-todo.php', true) . '; echo "cargado";';
$salida = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d display_errors=1 -r ' . escapeshellarg($codigo) . ' 2>&1');
$conMbstring = trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -n -r ' . escapeshellarg('echo (int) extension_loaded("mbstring");')));
comprobar('sin mbstring no se arranca y el mensaje lo dice', $conMbstring === '1' ? $salida === 'cargado' : str_contains($salida, 'Falta la extensión mbstring'));
