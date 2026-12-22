<?php

declare(strict_types=1);

// Arranca `php -S` sobre panel/ con la carpeta de datos temporal. Deja $listo, $proc y $base para las pruebas.

$sock = stream_socket_server('tcp://127.0.0.1:0');
$puerto = (int) explode(':', stream_socket_get_name($sock, false))[1];
fclose($sock);

$proc = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:{$puerto}", '-t', "{$raiz}/panel"],
    [0 => ['pipe', 'r'], 1 => ['file', $var . '/servidor.log', 'w'], 2 => ['file', $var . '/servidor.log', 'w']],
    $pipes,
    null,
    ['INTERRUPTORES_VAR' => $var, 'INTERRUPTORES_CADUCIDAD' => '6', 'PATH' => getenv('PATH') ?: '/usr/bin:/bin'],
);
$base = "http://127.0.0.1:{$puerto}/index.php";
$listo = false;
for ($k = 0; $k < 50 && !$listo; $k++) {
    $s = @fsockopen('127.0.0.1', $puerto);
    if ($s !== false) {
        fclose($s);
        $listo = true;
    } else {
        usleep(100000);
    }
}
comprobar('el servidor de prueba arranca', $listo);
