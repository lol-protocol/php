<?php

declare(strict_types=1);

// Prueba en vivo del panel: arranca `php -S` sobre panel/ con una carpeta de datos temporal
// y recorre los casos por HTTP (login, roles, CSRF, bloqueo, cierre de sesión).
//   php pruebas/panel.php

require_once __DIR__ . '/../src/cargar-todo.php';
require_once __DIR__ . '/panel/ayudas.php';

use LolProtocol\Interruptores\Usuarios;

$raiz = dirname(__DIR__);
$var = sys_get_temp_dir() . '/interruptores-panel-' . bin2hex(random_bytes(4));
mkdir($var, 0775, true);
$fallos = 0;
$pasadas = 0;

// --- Usuarios de prueba (sin el panel en marcha) ----------------------------

$usr = new Usuarios($var . '/usuarios.json');
$usr->crear('ana', 'editor', 'clave-de-ana-123');
$usr->crear('luis', 'lector', 'clave-de-luis-456');
$usr->crear('mario', 'editor', 'clave-de-mario-321');

require __DIR__ . '/panel/servidor.php';

if ($listo) {
    foreach ([
        'entrada',
        'cambios',
        'escenas',
        'lector',
        'bloqueo',
        'sesion',
        'accesos',
    ] as $caso) {
        require __DIR__ . "/panel/{$caso}.php";
    }
}

// El servidor no tiene que haber registrado avisos ni errores de PHP, aunque la página se viera bien.
$registro = (string) @file_get_contents($var . '/servidor.log');
comprobar('el servidor no registra errores de PHP', preg_match('/PHP (Fatal|Warning|Notice|Deprecated)/', $registro) !== 1,
    trim(substr($registro, 0, 300)));

// --- Limpieza ---------------------------------------------------------------

if (is_resource($proc)) {
    proc_terminate($proc);
    proc_close($proc);
}
foreach (glob($var . '/*') ?: [] as $archivo) {
    @unlink($archivo);
}
@rmdir($var);

echo "$pasadas pruebas del panel pasaron, $fallos fallaron.\n";
exit($fallos === 0 ? 0 : 1);
